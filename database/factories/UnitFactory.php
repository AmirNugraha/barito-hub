<?php

namespace Database\Factories;

use App\Shared\Enums\UnitType;
use App\Shared\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => 'Seksi '.fake()->words(2, true),
            'type' => UnitType::Section,
            'sees_all_units' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(10, 99),
        ];
    }
}
