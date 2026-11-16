<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class SystemStatus
{
    /**
     * Collect real, runtime facts about the Phase 1 foundation.
     *
     * @return array{
     *     laravel: string,
     *     php: string,
     *     environment: string,
     *     timezone: string,
     *     driver: string,
     *     database: string,
     *     database_connected: bool,
     *     tables: int,
     *     migrations: int,
     *     assets_built: bool
     * }
     */
    public function overview(): array
    {
        $database = $this->database();

        return [
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
            'environment' => app()->environment(),
            'timezone' => (string) config('app.timezone'),
            'driver' => (string) config('database.default'),
            'database' => $database['version'],
            'database_connected' => $database['connected'],
            'tables' => $this->tableCount(),
            'migrations' => $this->migrationCount(),
            'assets_built' => file_exists(public_path('build/manifest.json')),
        ];
    }

    /**
     * Foundation checklist rendered on the dashboard.
     *
     * @param  array{laravel: string, php: string, environment: string, timezone: string, driver: string, database: string, database_connected: bool, tables: int, migrations: int, assets_built: bool}  $overview
     * @return list<array{label: string, detail: string, ok: bool}>
     */
    public function checklist(array $overview): array
    {
        return [
            [
                'label' => 'Koneksi database',
                'detail' => $overview['database_connected']
                    ? sprintf('MySQL %s pada %s:%s', $overview['database'], config('database.connections.'.$overview['driver'].'.host'), config('database.connections.'.$overview['driver'].'.port'))
                    : 'Koneksi gagal — periksa konfigurasi .env',
                'ok' => $overview['database_connected'],
            ],
            [
                'label' => 'Skema & migrasi',
                'detail' => sprintf('%d tabel, %d migrasi tercatat', $overview['tables'], $overview['migrations']),
                'ok' => $overview['migrations'] >= 3 && $overview['tables'] >= 9,
            ],
            [
                'label' => 'Asset pipeline',
                'detail' => $overview['assets_built'] ? 'Vite manifest tersedia di public/build' : 'Jalankan npm run build atau npm run dev',
                'ok' => $overview['assets_built'],
            ],
            [
                'label' => 'Design token',
                'detail' => 'Token light/dark aktif melalui resources/css/app.css',
                'ok' => file_exists(resource_path('css/app.css')),
            ],
            [
                'label' => 'Alpine.js & tema',
                'detail' => 'Tema sistem/terang/gelap dengan penyimpanan lokal',
                'ok' => file_exists(resource_path('js/app.js')),
            ],
            [
                'label' => 'Halaman fondasi',
                'detail' => 'Ringkasan fondasi dan design system dapat diakses',
                'ok' => true,
            ],
        ];
    }

    /**
     * @return array{connected: bool, version: string}
     */
    private function database(): array
    {
        try {
            $version = match (DB::getDriverName()) {
                'mysql', 'mariadb' => (string) (DB::selectOne('select version() as version')->version ?? ''),
                'sqlite' => 'SQLite '.(string) (DB::selectOne('select sqlite_version() as version')->version ?? ''),
                default => DB::getDriverName(),
            };

            return ['connected' => true, 'version' => $version];
        } catch (Throwable) {
            return ['connected' => false, 'version' => 'tidak tersedia'];
        }
    }

    private function tableCount(): int
    {
        try {
            if (DB::getDriverName() === 'mysql') {
                return (int) DB::table('information_schema.tables')
                    ->where('table_schema', DB::getDatabaseName())
                    ->count();
            }

            return count(Schema::getTables());
        } catch (Throwable) {
            return 0;
        }
    }

    private function migrationCount(): int
    {
        try {
            return (int) DB::table('migrations')->count();
        } catch (Throwable) {
            return 0;
        }
    }
}
