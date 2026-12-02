<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runtime health checks used by the `app:health-check` command and the public
 * `/health` probe. Critical checks decide whether the app can serve traffic;
 * extended checks catch operational drift (stuck queue, dead scheduler) that
 * should page an operator but must not pull the app out of a load balancer.
 */
class HealthCheck
{
    /**
     * @return list<array{name: string, label: string, ok: bool, detail: string}>
     */
    public function critical(): array
    {
        return [
            $this->database(),
            $this->cache(),
            $this->storage(),
        ];
    }

    /**
     * @return list<array{name: string, label: string, ok: bool, detail: string}>
     */
    public function extended(): array
    {
        return [
            $this->queue(),
            $this->heartbeat(),
        ];
    }

    /**
     * @return list<array{name: string, label: string, ok: bool, detail: string}>
     */
    public function all(): array
    {
        return [...$this->critical(), ...$this->extended()];
    }

    public function healthy(): bool
    {
        return $this->everyCheckPasses($this->all());
    }

    public function criticalHealthy(): bool
    {
        return $this->everyCheckPasses($this->critical());
    }

    /**
     * @param  list<array{name: string, label: string, ok: bool, detail: string}>  $checks
     */
    private function everyCheckPasses(array $checks): bool
    {
        foreach ($checks as $check) {
            if (! $check['ok']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{name: string, label: string, ok: bool, detail: string}
     */
    private function database(): array
    {
        try {
            DB::select('select 1');

            return [
                'name' => 'database',
                'label' => 'Database',
                'ok' => true,
                'detail' => 'Koneksi database berhasil ('.DB::getDriverName().').',
            ];
        } catch (Throwable) {
            return [
                'name' => 'database',
                'label' => 'Database',
                'ok' => false,
                'detail' => 'Koneksi database gagal.',
            ];
        }
    }

    /**
     * @return array{name: string, label: string, ok: bool, detail: string}
     */
    private function cache(): array
    {
        $key = 'monitoring:health:'.Str::random(16);

        try {
            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);
            Cache::forget($key);

            return [
                'name' => 'cache',
                'label' => 'Cache',
                'ok' => $value === 'ok',
                'detail' => $value === 'ok'
                    ? 'Baca/tulis cache berhasil ('.config('cache.default').').'
                    : 'Cache tidak mengembalikan nilai yang ditulis.',
            ];
        } catch (Throwable) {
            return [
                'name' => 'cache',
                'label' => 'Cache',
                'ok' => false,
                'detail' => 'Baca/tulis cache gagal.',
            ];
        }
    }

    /**
     * @return array{name: string, label: string, ok: bool, detail: string}
     */
    private function storage(): array
    {
        $path = 'health/'.Str::random(16).'.txt';

        try {
            Storage::disk('local')->put($path, 'ok');
            $ok = Storage::disk('local')->get($path) === 'ok';
            Storage::disk('local')->delete($path);

            return [
                'name' => 'storage',
                'label' => 'Penyimpanan',
                'ok' => $ok,
                'detail' => $ok
                    ? 'Tulis/baca/hapus berkas berhasil.'
                    : 'Berkas uji tidak dapat dibaca kembali.',
            ];
        } catch (Throwable) {
            return [
                'name' => 'storage',
                'label' => 'Penyimpanan',
                'ok' => false,
                'detail' => 'Penyimpanan tidak dapat ditulis.',
            ];
        }
    }

    /**
     * @return array{name: string, label: string, ok: bool, detail: string}
     */
    private function queue(): array
    {
        $connection = (string) config('queue.default');

        if ($connection !== 'database') {
            return [
                'name' => 'queue',
                'label' => 'Antrean',
                'ok' => true,
                'detail' => 'Driver antrean "'.$connection.'" tidak memakai tabel jobs.',
            ];
        }

        try {
            $pending = (int) DB::table('jobs')->count();
            $failed = (int) DB::table('failed_jobs')->count();
            $threshold = (int) config('monitoring.queue.backlog_threshold');

            return [
                'name' => 'queue',
                'label' => 'Antrean',
                'ok' => $pending < $threshold,
                'detail' => sprintf(
                    '%d job menunggu (ambang %d), %d job gagal.',
                    $pending,
                    $threshold,
                    $failed,
                ),
            ];
        } catch (Throwable) {
            return [
                'name' => 'queue',
                'label' => 'Antrean',
                'ok' => false,
                'detail' => 'Tabel antrean tidak dapat dibaca.',
            ];
        }
    }

    /**
     * @return array{name: string, label: string, ok: bool, detail: string}
     */
    private function heartbeat(): array
    {
        $key = (string) config('monitoring.heartbeat.key');
        $maxAge = (int) config('monitoring.heartbeat.max_age_minutes');

        try {
            $last = Cache::get($key);
        } catch (Throwable) {
            return [
                'name' => 'scheduler',
                'label' => 'Scheduler',
                'ok' => false,
                'detail' => 'Heartbeat scheduler tidak dapat dibaca.',
            ];
        }

        if ($last === null) {
            return [
                'name' => 'scheduler',
                'label' => 'Scheduler',
                'ok' => false,
                'detail' => 'Belum ada heartbeat. Pastikan scheduler berjalan.',
            ];
        }

        try {
            $lastAt = Carbon::parse((string) $last);
        } catch (Throwable) {
            return [
                'name' => 'scheduler',
                'label' => 'Scheduler',
                'ok' => false,
                'detail' => 'Nilai heartbeat tidak valid.',
            ];
        }

        $age = (int) $lastAt->diffInMinutes(now(), true);

        return [
            'name' => 'scheduler',
            'label' => 'Scheduler',
            'ok' => $age <= $maxAge,
            'detail' => sprintf(
                'Heartbeat terakhir %s lalu (batas %d menit).',
                $age.' menit',
                $maxAge,
            ),
        ];
    }
}
