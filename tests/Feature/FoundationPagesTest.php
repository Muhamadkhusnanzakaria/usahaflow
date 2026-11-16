<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FoundationPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_runtime_status_from_mysql(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('lang="id"', false)
            ->assertSee('Fondasi UsahaFlow')
            ->assertSee(app()->version())
            ->assertSee(PHP_VERSION)
            ->assertSee('Fondasi aktif');

        $status = $response->viewData('status');

        $this->assertTrue($status['database_connected']);
        $this->assertSame('mysql', $status['driver']);
        $this->assertGreaterThanOrEqual(3, $status['migrations']);
        $this->assertGreaterThanOrEqual(9, $status['tables']);
    }

    public function test_dashboard_renders_foundation_checklist(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Checklist fondasi')
            ->assertSee('Koneksi database')
            ->assertSee('Skema &amp; migrasi', false);

        $checklist = $response->viewData('checklist');

        $this->assertCount(6, $checklist);
        $this->assertArrayHasKey('ok', $checklist[0]);
    }

    public function test_design_system_page_renders_documented_tokens(): void
    {
        $response = $this->get('/design');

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
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('usahaflow.theme')
            ->assertSee('prefers-color-scheme')
            ->assertDontSee('fonts.bunny.net')
            ->assertDontSee('fonts.googleapis.com')
            ->assertDontSee('fonts.gstatic.com');
    }

    public function test_tests_run_against_the_mysql_test_database(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('usahaflow_test', DB::connection()->getDatabaseName());
    }
}
