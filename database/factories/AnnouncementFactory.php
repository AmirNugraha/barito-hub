<?php

namespace Database\Factories;

use App\Modules\Hub\Enums\AnnouncementLevel;
use App\Modules\Hub\Models\Announcement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => null,
            'title' => fake()->sentence(4),
            'body' => fake()->sentence(10),
            'level' => AnnouncementLevel::Info,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addWeek(),
            'is_active' => true,
        ];
    }
}
