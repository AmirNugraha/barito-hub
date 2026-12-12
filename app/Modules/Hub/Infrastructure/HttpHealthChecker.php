<?php

namespace App\Modules\Hub\Infrastructure;

use App\Shared\Contracts\HealthChecker;
use App\Shared\Data\HealthCheckResult;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cek status lewat satu permintaan GET tanpa cookie dan tanpa mengikuti
 * pengalihan. Aplikasi dianggap aktif bila server menjawab dengan kode di
 * bawah 500: 3xx (misalnya ke halaman login) dan 401/403 tetap berarti
 * server hidup. Waktu habis, galat koneksi, dan 5xx berarti tidak aktif.
 */
final class HttpHealthChecker implements HealthChecker
{
    public function check(string $url): HealthCheckResult
    {
        $started = hrtime(true);

        try {
            $response = Http::timeout(max(1, (int) config('hub.health_check.timeout', 5)))
                ->connectTimeout(max(1, (int) config('hub.health_check.timeout', 5)))
                ->withoutRedirecting()
                ->withUserAgent(config('app.name').' status check')
                ->get($url);

            $status = $response->status();

            return new HealthCheckResult($status, $this->elapsed($started), $status < 500);
        } catch (Throwable) {
            return new HealthCheckResult(null, $this->elapsed($started), false);
        }
    }

    private function elapsed(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
