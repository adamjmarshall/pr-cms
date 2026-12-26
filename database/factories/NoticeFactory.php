<?php

namespace AdamMarshall\FilamentCms\Database\Factories;

use AdamMarshall\FilamentCms\Models\Notice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notice>
 */
class NoticeFactory extends Factory
{
    protected $model = Notice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'message' => fake()->sentence(),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ];
    }
}
