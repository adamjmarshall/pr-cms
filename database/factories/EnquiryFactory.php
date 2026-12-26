<?php

namespace AdamMarshall\FilamentCms\Database\Factories;

use AdamMarshall\FilamentCms\Models\Enquiry;
use AdamMarshall\FilamentCms\Models\Form;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    protected $model = Enquiry::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'form_id' => Form::factory(),
            'type' => 'General',
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'answers' => [['label' => 'Phone', 'value' => fake()->phoneNumber()]],
        ];
    }
}
