<?php

namespace App\Modules\Hub\Events;

use App\Modules\Hub\Enums\AccessResult;
use App\Modules\Hub\Enums\ClickSource;
use App\Modules\Hub\Models\Application;
use App\Shared\Models\User;

/**
 * Tombol Buka ditekan dan aksesnya sudah diperiksa (diizinkan atau ditolak).
 */
final readonly class ApplicationOpened
{
    public function __construct(
        public Application $application,
        public ?User $user,
        public ClickSource $source,
        public AccessResult $result,
    ) {}
}
