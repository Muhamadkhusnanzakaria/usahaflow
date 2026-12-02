<?php

namespace Tests\Feature;

use App\Support\HealthCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_a_minimal_ok_response(): void
    {
        $response = $this->get('/health');

        $response->assertOk()->assertExactJson(['status' => 'ok']);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_health_endpoint_ignores_extended_checks(): void
    {
        Cache::forget((string) config('monitoring.heartbeat.key'));

        $this->get('/health')->assertOk();
    }

    public function test_health_endpoint_returns_503_when_a_critical_check_fails(): void
    {
        $this->app->instance(HealthCheck::class, new class extends HealthCheck
        {
            /**
             * @return list<array{name: string, label: string, ok: bool, detail: string}>
             */
            public function critical(): array
            {
                return [[
                    'name' => 'database',
                    'label' => 'Database',
                    'ok' => false,
                    'detail' => 'Koneksi database gagal.',
                ]];
            }
        });

        $this->get('/health')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'unavailable'])
            ->assertDontSee('Koneksi database gagal');
    }

    public function test_heartbeat_command_records_a_timestamp(): void
    {
        Cache::forget((string) config('monitoring.heartbeat.key'));

        $this->artisan('app:heartbeat')->assertSuccessful();

        $this->assertNotNull(Cache::get((string) config('monitoring.heartbeat.key')));
    }

    public function test_health_command_passes_with_a_fresh_heartbeat(): void
    {
        $this->recordHeartbeat();

        $this->artisan('app:health-check')->assertSuccessful();
    }

    public function test_health_command_fails_without_a_heartbeat(): void
    {
        Cache::forget((string) config('monitoring.heartbeat.key'));

        $this->artisan('app:health-check')->assertFailed();
    }

    public function test_health_command_fails_with_a_stale_heartbeat(): void
    {
        $maxAge = (int) config('monitoring.heartbeat.max_age_minutes');

        Cache::forever(
            (string) config('monitoring.heartbeat.key'),
            now()->subMinutes($maxAge + 1)->toIso8601String(),
        );

        $this->artisan('app:health-check')->assertFailed();
    }

    public function test_health_command_fails_when_the_queue_backlog_exceeds_the_threshold(): void
    {
        config([
            'queue.default' => 'database',
            'monitoring.queue.backlog_threshold' => 1,
        ]);

        $this->recordHeartbeat();
        $this->insertQueuedJob();
        $this->insertQueuedJob();

        $this->artisan('app:health-check')->assertFailed();
    }

    public function test_health_command_outputs_json(): void
    {
        $this->recordHeartbeat();

        $exitCode = Artisan::call('app:health-check', ['--json' => true]);
        $payload = json_decode(Artisan::output(), true);

        $this->assertSame(0, $exitCode);
        $this->assertIsArray($payload);
        $this->assertSame('ok', $payload['status']);
        $this->assertNotEmpty($payload['checks']);
    }

    public function test_health_check_reports_critical_and_extended_checks(): void
    {
        $names = array_column((new HealthCheck)->all(), 'name');

        $this->assertSame(['database', 'cache', 'storage', 'queue', 'scheduler'], $names);
    }

    private function recordHeartbeat(): void
    {
        Cache::forever((string) config('monitoring.heartbeat.key'), now()->toIso8601String());
    }

    private function insertQueuedJob(): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->timestamp,
            'created_at' => now()->timestamp,
        ]);
    }
}
