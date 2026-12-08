<?php

namespace App\Shared\Events;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use App\Shared\Support\IdentifierHasher;
use App\Shared\Support\MetadataSanitizer;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;

final class DatabaseEventRecorder implements EventRecorder
{
    public function __construct(
        private readonly AuthFactory $auth,
        private readonly Request $request,
        private readonly IdentifierHasher $hasher,
        private readonly MetadataSanitizer $sanitizer,
    ) {}

    public function record(
        string $type,
        string $module,
        EventOutcome $outcome,
        ?Model $subject = null,
        ?Authenticatable $actor = null,
        array $metadata = [],
    ): void {
        $actor ??= $this->auth->guard()->user();
        $requestId = Context::get('request_id');

        AppEvent::query()->create([
            'occurred_at' => now(),
            'event_type' => $type,
            'module' => $module,
            'outcome' => $outcome,
            'actor_id' => $actor?->getAuthIdentifier(),
            'actor_role' => $this->roleOf($actor),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey() !== null ? (string) $subject->getKey() : null,
            'ip_hash' => $this->hasher->hash($this->request->ip()),
            'request_id' => is_string($requestId) ? $requestId : null,
            'metadata' => $this->sanitizer->sanitize($metadata) ?: null,
        ]);
    }

    private function roleOf(?Authenticatable $actor): ?string
    {
        if (! $actor instanceof User) {
            return null;
        }

        $role = $actor->getRoleNames()->first();

        return is_string($role) ? $role : null;
    }
}
