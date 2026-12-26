<?php

use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

test('drafts and scheduled content are not published', function (string $model) {
    $live = $model::factory()->create();
    $model::factory()->create(['published_at' => null]);
    $model::factory()->create(['published_at' => now()->addWeek()]);

    expect($model::query()->published()->pluck('id')->all())->toBe([$live->id]);
})->with([
    'pages' => [Page::class],
    'news' => [NewsPost::class],
]);

test('tables are prefixed so they can sit alongside the host app\'s own', function () {
    foreach (['pages', 'news_posts', 'documents', 'links'] as $table) {
        expect(Schema::hasTable('cms_'.$table))->toBeTrue()
            ->and(Schema::hasTable($table))->toBeFalse();
    }
});

test('the blocks component renders every block type and skips unknown ones', function () {
    $html = Blade::render('<x-filament-cms::blocks :blocks="$blocks" />', ['blocks' => [
        ['type' => 'heading', 'data' => ['text' => 'Our story', 'level' => 'h2']],
        ['type' => 'rich_text', 'data' => ['body' => '<p>Welcome aboard</p>']],
        ['type' => 'image', 'data' => ['image' => 'pages/engine.jpg', 'alt' => 'An engine', 'caption' => 'At Rowsley']],
        ['type' => 'button', 'data' => ['label' => 'Get involved', 'url' => 'https://example.com/join']],
        ['type' => 'retired', 'data' => []],
    ]]);

    expect($html)
        ->toContain('Our story')
        ->toContain('<p>Welcome aboard</p>')
        ->toContain(Storage::disk('cms')->url('pages/engine.jpg'))
        ->toContain('At Rowsley')
        ->toContain('https://example.com/join');
});

test('the blocks component copes with a page that has no content', function () {
    expect(Blade::render('<x-filament-cms::blocks :blocks="null" />'))->toContain('<div');
});
