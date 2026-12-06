<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FoundationPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_runtime_status_from_mysql(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user, name: 'Kopi Senja');

        $response = $this->actingAs($user)->get('/');

        $response->assertOk()
            ->assertSee('lang="id"', false)
            ->assertSee('Ringkasan Workspace')
            ->assertSee('Kopi Senja')
            ->assertSee('Kesehatan platform')
            ->assertSee(app()->version())
            ->assertSee(PHP_VERSION);

        $status = $response->viewData('status');

        $this->assertTrue($status['database_connected']);
        $this->assertSame('mysql', $status['driver']);
        $this->assertGreaterThanOrEqual(7, $status['migrations']);
        $this->assertGreaterThanOrEqual(12, $status['tables']);

        $this->assertSame($workspace->id, $response->viewData('workspace')->id);
    }

    public function test_dashboard_renders_foundation_checklist(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk()
            ->assertSee('Checklist fondasi runtime')
            ->assertSee('Koneksi database')
            ->assertSee('Skema &amp; migrasi', false);

        $checklist = $response->viewData('checklist');

        $this->assertCount(6, $checklist);
        $this->assertArrayHasKey('ok', $checklist[0]);
    }

    public function test_design_system_page_renders_documented_tokens(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $response = $this->actingAs($user)->get('/design');

        $response->assertOk()
            ->assertSee('Design System')
            ->assertSee('Plus Jakarta Sans')
            ->assertSee('--ui-brand')
            ->assertSee('usahaflow.theme');
    }

    public function test_health_endpoint_is_reachable(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_assets_are_bundled_locally_and_theme_resolves_before_paint(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk()
            ->assertSee('usahaflow.theme')
            ->assertSee('prefers-color-scheme')
            ->assertSee('aria-controls="mobile-navigation"', false)
            ->assertSee('id="mobile-navigation"', false)
            ->assertDontSee('fonts.bunny.net')
            ->assertDontSee('fonts.googleapis.com')
            ->assertDontSee('fonts.gstatic.com');
    }

    public function test_input_and_progress_components_expose_accessible_descriptions(): void
    {
        $error = Blade::render('<x-input name="amount" label="Jumlah" hint="Isi angka" error="Jumlah wajib diisi" />');

        $this->assertStringContainsString('aria-describedby="amount-error"', $error);
        $this->assertStringContainsString('aria-invalid="true"', $error);
        $this->assertStringNotContainsString('id="amount-hint"', $error);

        $hint = Blade::render('<x-input name="amount" label="Jumlah" hint="Isi angka" />');

        $this->assertStringContainsString('aria-describedby="amount-hint"', $hint);
        $this->assertStringNotContainsString('aria-invalid="true"', $hint);

        $progress = Blade::render('<x-progress :value="40" label="Progres proyek" />');

        $this->assertStringContainsString('role="progressbar"', $progress);
        $this->assertStringContainsString('aria-label="Progres proyek"', $progress);
        $this->assertStringContainsString('aria-valuenow="40"', $progress);
    }

    public function test_tests_run_against_the_mysql_test_database(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('usahaflow_test', DB::connection()->getDatabaseName());
    }
}
