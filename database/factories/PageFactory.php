<?php

namespace AdamMarshall\FilamentCms\Database\Factories;

use AdamMarshall\FilamentCms\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $title = fake()->unique()->words(3, true),
            'slug' => Str::slug($title),
            'content' => [
                ['type' => 'rich_text', 'data' => ['body' => '<p>'.fake()->paragraph().'</p>']],
            ],
            'show_in_menu' => true,
            'sort_order' => 0,
            'published_at' => now()->subDay(),
        ];
    }
}
