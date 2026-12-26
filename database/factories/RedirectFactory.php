<?php

namespace AdamMarshall\FilamentCms\Database\Factories;

use AdamMarshall\FilamentCms\Models\Redirect;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Redirect>
 */
class RedirectFactory extends Factory
{
    protected $model = Redirect::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from' => '/'.fake()->unique()->slug(),
            'to' => '/'.fake()->unique()->slug(),
            'permanent' => true,
        ];
    }
}
