<?php

namespace App\Modules\Bmn\Models;

use App\Modules\Bmn\Policies\MasterDataPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lokasi simpan barang: gedung dan ruang.
 *
 * @property int $id
 * @property string $building
 * @property string $room
 * @property string|null $description
 * @property bool $is_active
 */
#[Table('bmn_locations')]
#[UsePolicy(MasterDataPolicy::class)]
#[Fillable(['building', 'room', 'description', 'is_active'])]
class Location extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function label(): string
    {
        return $this->building.' - '.$this->room;
    }

    /**
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'location_id');
    }
}
