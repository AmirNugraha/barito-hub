<?php

namespace Database\Factories;

use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Layanan '.fake()->unique()->words(2, true);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'icon' => 'squares-2x2',
            'short_description' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'requires_login' => true,
            'network_scope' => NetworkScope::Anywhere,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 99),
        ];
    }

    public function public(): static
    {
        return $this->state(['requires_login' => false, 'network_scope' => NetworkScope::Anywhere]);
    }

    public function officeOnly(): static
    {
        return $this->state(['network_scope' => NetworkScope::OfficeOnly]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
