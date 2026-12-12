<?php

namespace App\Modules\Hub\Actions\Catalog;

use App\Modules\Hub\Catalog\CatalogRepository;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Models\ServiceFavorite;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Menyematkan atau melepas layanan favorit di beranda (F16). Hanya layanan
 * yang tampil di katalog yang bisa disematkan. Mengembalikan true bila
 * layanan kini menjadi favorit.
 */
final class ToggleFavorite
{
    public const MAX = 12;

    public function __construct(
        private readonly CatalogRepository $catalog,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $user, string $slug): bool
    {
        if (! $user->is_active) {
            throw new AuthorizationException;
        }

        $service = $this->catalog->find($slug) !== null
            ? Service::query()->where('slug', $slug)->first()
            : null;

        if ($service === null) {
            throw new NotFoundHttpException;
        }

        $existing = ServiceFavorite::query()->where('user_id', $user->id)->where('service_id', $service->id)->first();

        if ($existing !== null) {
            $existing->delete();
            $this->events->record('catalog.favorite.removed', 'hub', EventOutcome::Success, $service, $user);

            return false;
        }

        if (ServiceFavorite::query()->where('user_id', $user->id)->count() >= self::MAX) {
            throw ValidationException::withMessages(['favorite' => __('catalog.favorites.limit', ['max' => self::MAX])]);
        }

        ServiceFavorite::query()->firstOrCreate(['user_id' => $user->id, 'service_id' => $service->id]);
        $this->events->record('catalog.favorite.added', 'hub', EventOutcome::Success, $service, $user);

        return true;
    }
}
