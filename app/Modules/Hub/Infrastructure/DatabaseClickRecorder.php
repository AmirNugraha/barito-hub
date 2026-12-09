<?php

namespace App\Modules\Hub\Infrastructure;

use App\Modules\Hub\Models\ClickLog;
use App\Shared\Contracts\ClickRecorder;
use App\Shared\Support\IdentifierHasher;
use Illuminate\Http\Request;

/**
 * Menyimpan klik ke click_logs. IP disimpan sebagai HMAC, bukan alamat asli.
 */
final class DatabaseClickRecorder implements ClickRecorder
{
    public function __construct(
        private readonly Request $request,
        private readonly IdentifierHasher $hasher,
    ) {}

    public function record(int $serviceId, int $applicationId, ?int $userId, string $source, string $result): void
    {
        ClickLog::query()->create([
            'service_id' => $serviceId,
            'application_id' => $applicationId,
            'user_id' => $userId,
            'source' => $source,
            'result' => $result,
            'ip_hash' => $this->hasher->hash($this->request->ip()),
            'clicked_at' => now(),
        ]);
    }
}
