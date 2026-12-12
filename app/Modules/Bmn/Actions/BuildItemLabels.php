<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Models\Item;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Contracts\QrCodeGenerator;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use App\Shared\Support\PublicId;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menyiapkan label QR barang untuk dicetak dari halaman HTML (AC10). QR
 * berisi URL /bmn/barang/{kode} yang dibentuk dari APP_URL; pemindai harus
 * login dulu sebelum diteruskan ke detail barang.
 */
final class BuildItemLabels
{
    public const MAX = 200;

    public function __construct(
        private readonly QrCodeGenerator $qr,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @param  list<string>  $itemIds  public_id (ULID) barang
     * @return list<array{code: string, name: string, location: string, qr: string}> qr = data URI SVG
     *
     * @throws ValidationException
     */
    public function __invoke(User $operator, array $itemIds): array
    {
        Gate::forUser($operator)->authorize('printLabels', Item::class);

        $itemIds = array_values(array_unique(array_filter($itemIds, fn (string $id): bool => PublicId::isValid($id))));

        if ($itemIds === []) {
            throw ValidationException::withMessages(['items' => __('bmn.errors.no_labels')]);
        }

        if (count($itemIds) > self::MAX) {
            throw ValidationException::withMessages(['items' => __('bmn.errors.too_many_labels', ['max' => self::MAX])]);
        }

        $labels = Item::query()
            ->with('location')
            ->whereIn('public_id', $itemIds)
            ->whereNotNull('inventory_code')
            ->orderBy('inventory_code')
            ->get()
            ->map(fn (Item $item): array => [
                'code' => (string) $item->inventory_code,
                'name' => $item->name,
                'location' => $item->location->label(),
                'qr' => 'data:image/svg+xml;base64,'.base64_encode($this->qr->svg(self::url((string) $item->inventory_code))),
            ])
            ->all();

        $this->events->record('bmn.label.printed', 'bmn', EventOutcome::Success, null, $operator, ['count' => count($labels)]);

        return $labels;
    }

    public static function url(string $inventoryCode): string
    {
        return route('bmn.items.label', ['code' => $inventoryCode]);
    }
}
