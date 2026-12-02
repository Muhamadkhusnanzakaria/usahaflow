<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class HeartbeatCommand extends Command
{
    protected $signature = 'app:heartbeat';

    protected $description = 'Record a scheduler heartbeat for health monitoring';

    public function handle(): int
    {
        Cache::forever((string) config('monitoring.heartbeat.key'), now()->toIso8601String());

        $this->info('Heartbeat scheduler diperbarui.');

        return self::SUCCESS;
    }
}
