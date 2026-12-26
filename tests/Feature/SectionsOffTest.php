<?php

use AdamMarshall\FilamentCms\Filament\Blocks\SectionBlocks;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\CreatePage;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\ReusableTextResource;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Page;
use Filament\Forms\Components\Builder;
use Filament\Panel;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

test('nothing new is offered unless the website turns it on', function () {
    signInWith('Manage Website Pages');

    Livewire::test(CreatePage::class)->assertFormFieldExists('content', function (Builder $builder): bool {
        expect(array_map(fn ($block) => $block->getName(), array_values($builder->getBlockPickerBlocks())))
            ->toBe(['heading', 'rich_text', 'image', 'button', 'photo', 'opening_times']);

        return true;
    });

    FilamentCmsPlugin::make()->register($panel = Panel::make()->id('other'));
    expect($panel->getResources())->not->toContain(ReusableTextResource::class);
});

test('the section blocks need the image library', function () {
    FilamentCmsPlugin::make()->sectionBlocks()->register(Panel::make()->id('other'));
})->throws(LogicException::class, 'imageLibrary()');

test('a website can name its background colours and leave some out', function () {
    expect(FilamentCmsPlugin::make()->sectionBlocks()->getSectionBackgrounds())->toBe(SectionBlocks::BACKGROUNDS)
        ->and(FilamentCmsPlugin::make()->sectionBlocks(backgrounds: ['white' => 'White', 'brand' => 'Dark red', 'pink' => 'Pink'])->getSectionBackgrounds())
        ->toBe(['white' => 'White', 'brand' => 'Dark red']);
});

test('the original blocks render exactly as they did before', function () {
    $html = Blade::render('<x-filament-cms::blocks :blocks="$blocks" />', ['blocks' => [
        ['type' => 'heading', 'data' => ['text' => 'Our history', 'level' => 'h2']],
        ['type' => 'heading', 'data' => ['text' => 'Early days', 'level' => 'h3']],
        ['type' => 'rich_text', 'data' => ['body' => '<p>It began in <strong>1975</strong>.</p>']],
        ['type' => 'image', 'data' => ['image' => 'pages/a.jpg', 'alt' => 'An engine', 'caption' => 'Rowsley']],
        ['type' => 'button', 'data' => ['label' => 'Join', 'url' => 'https://example.com']],
        ['type' => 'unknown', 'data' => []],
    ]]);

    expect(preg_replace('/\s+/', ' ', trim($html)))->toBe(preg_replace('/\s+/', ' ', trim(<<<'HTML'
        <div class="space-y-4 leading-relaxed">
        <h2 class="mt-8 border-b border-stone-200 pb-1 text-2xl font-bold text-brand-700">Our history</h2>
        <h3 class="mt-6 text-xl font-semibold text-stone-900">Early days</h3>
        <div class="[&_a]:text-brand-700 [&_a]:underline [&_h1]:mt-8 [&_h1]:text-3xl [&_h1]:font-bold [&_h1]:text-brand-700 [&_h2]:mt-8 [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-brand-700 [&_h3]:mt-6 [&_h3]:text-xl [&_h3]:font-semibold [&_img]:rounded [&_ol]:list-decimal [&_ol]:pl-6 [&_p]:mb-3 [&_ul]:list-disc [&_ul]:pl-6"> <p>It began in <strong>1975</strong>.</p>
        </div>
        <figure> <img src="/storage/pages/a.jpg" alt="An engine" loading="lazy" class="w-full rounded"> <figcaption class="mt-1 text-sm text-stone-600">Rowsley</figcaption> </figure>
        <p> <a href="https://example.com" class="inline-block rounded bg-brand-700 px-5 py-2.5 font-medium text-white hover:bg-brand-800">Join</a> </p>
        </div>
        HTML)));
});

test('a page knows whether it has a hero', function () {
    expect(Page::factory()->make(['content' => null])->hasHero())->toBeFalse()
        ->and(Page::factory()->make(['content' => [['type' => 'heading', 'data' => []]]])->hasHero())->toBeFalse()
        ->and(Page::factory()->make(['content' => [['type' => 'hero', 'data' => []]]])->hasHero())->toBeTrue();
});
