<?php

namespace AdamMarshall\FilamentCms\Database\Factories;

use AdamMarshall\FilamentCms\Models\Form;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Form>
 */
class FormFactory extends Factory
{
    protected $model = Form::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'types' => [['key' => 'general', 'label' => 'General']],
            'questions' => [
                ['key' => 'name', 'kind' => 'name', 'label' => 'Name'],
                ['key' => 'email', 'kind' => 'email', 'label' => 'Email'],
            ],
        ];
    }
}
