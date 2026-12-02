<?php

namespace App\Console\Commands;

use App\Support\HealthCheck;
use Illuminate\Console\Command;

class HealthCheckCommand extends Command
{
    protected $signature = 'app:health-check {--json : Tampilkan hasil sebagai JSON}';

    protected $description = 'Run critical and extended runtime health checks';

    public function handle(HealthCheck $health): int
    {
        $checks = $health->all();
        $healthy = $health->healthy();

        if ((bool) $this->option('json')) {
            $this->line((string) json_encode([
                'status' => $healthy ? 'ok' : 'fail',
                'checked_at' => now()->toIso8601String(),
                'checks' => $checks,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $healthy ? self::SUCCESS : self::FAILURE;
        }

        $this->table(
            ['Pemeriksaan', 'Status', 'Detail'],
            array_map(fn (array $check): array => [
                $check['label'],
                $check['ok'] ? 'OK' : 'GAGAL',
                $check['detail'],
            ], $checks),
        );

        $this->line($healthy
            ? 'Semua pemeriksaan lulus.'
            : 'Ada pemeriksaan yang gagal. Periksa detail di atas.');

        return $healthy ? self::SUCCESS : self::FAILURE;
    }
}
