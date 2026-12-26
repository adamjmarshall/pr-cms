<?php

namespace AdamMarshall\FilamentCms\Database\Factories;

use AdamMarshall\FilamentCms\Models\ReusableText;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReusableText>
 */
class ReusableTextFactory extends Factory
{
    protected $model = ReusableText::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'body' => '<p>'.fake()->paragraph().'</p>',
        ];
    }
}
