<?php

namespace Database\Factories;

use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Aplikasi '.fake()->unique()->words(2, true);

        return [
            'service_id' => Service::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'url' => 'https://'.Str::slug($name).'.example.test/masuk',
            'inherit_access' => true,
            'requires_login' => true,
            'network_scope' => NetworkScope::Anywhere,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 99),
        ];
    }

    /**
     * Aturan akses sendiri (tidak mewarisi layanan).
     *
     * @param  array<string, mixed>  $rules
     */
    public function ownAccess(array $rules): static
    {
        return $this->state(['inherit_access' => false, ...$rules]);
    }
}
