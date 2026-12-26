<?php

use AdamMarshall\FilamentCms\Filament\Forms\ContentBuilder;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\CreatePage;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\EditPage;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Images\ImageUsages;
use AdamMarshall\FilamentCms\Models\Image;
use AdamMarshall\FilamentCms\Models\Page;
use Filament\Forms\Components\Builder;
use Filament\Schemas\Schema as FilamentSchema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * One of each block, with every field filled in.
 *
 * @return array<array{type: string, data: array<string, mixed>}>
 */
function everyBlock(): array
{
    $image = fn (string $alt): array => ['library_image' => Image::factory()->create(['alt' => $alt])->id, 'alt' => null, 'caption' => null];
    $links = [['label' => 'Book now', 'url' => 'https://tickets.example.com'], ['label' => 'Find us', 'url' => '/find-us']];
    $facts = [['label' => 'Group size', 'value' => '20 or more']];

    return [
        ['type' => 'hero', 'data' => ['heading' => 'The Palatine', 'subheading' => 'Afternoon tea', 'text' => 'Step aboard', 'image' => $image('Hero photo'), 'links' => $links, 'layout' => 'beside', 'background' => 'brand']],
        ['type' => 'key_facts', 'data' => ['heading' => null, 'style' => 'strip', 'intro' => null, 'items' => [['label' => 'Season', 'value' => 'March to October', 'note' => 'Saturdays', 'url' => '/dates']], 'background' => 'accent', 'anchor' => null]],
        ['type' => 'cards', 'data' => ['heading' => 'More ways to travel', 'layout' => 'photo', 'intro' => 'Pick one', 'items' => [['image' => $image('Card photo'), 'heading' => 'Drive an engine', 'price' => '£480', 'text' => 'Take the controls', 'highlight' => 'Steam or diesel', 'facts' => $facts, 'links' => $links]], 'link_style' => 'links', 'note' => 'Times are approximate', 'background' => 'tinted', 'anchor' => 'cards']],
        ['type' => 'photo_text', 'data' => ['heading' => 'Groups', 'side' => 'right', 'image' => $image('Groups photo'), 'text' => '<p>Travel for <strong>less</strong></p>', 'facts' => $facts, 'links' => $links, 'background' => 'white', 'anchor' => 'groups']],
        ['type' => 'price_list', 'data' => ['heading' => 'Buffets', 'layout' => 'list', 'intro' => 'Per person', 'image' => $image('Buffet photo'), 'items' => [['name' => 'Gold', 'price' => '£14.50', 'description' => 'With salmon'], ['name' => 'Tea', 'price' => null, 'description' => null]], 'text' => '<p>Book ahead</p>', 'links' => $links, 'background' => 'brand', 'anchor' => null]],
        ['type' => 'questions', 'data' => ['heading' => 'Before you book', 'intro' => 'Please read', 'items' => [['reusable_text' => null, 'question' => 'Can I bring my dog?', 'answer' => '<p>Assistance dogs only</p>'], ['reusable_text' => null, 'question' => 'Is there parking?', 'answer' => '<p>Yes</p>']], 'links' => $links, 'background' => 'light', 'anchor' => 'questions']],
        ['type' => 'contact_box', 'data' => ['heading' => 'Questions?', 'text' => 'Leave a message', 'phone' => '01629 735318', 'email' => 'bookings@example.com', 'links' => [], 'background' => 'accent', 'anchor' => null]],
        ['type' => 'gallery', 'data' => ['heading' => 'On board', 'intro' => 'Our carriages', 'images' => [['image' => $image('First photo')], ['image' => $image('Second photo')]], 'background' => 'white', 'anchor' => null]],
        ['type' => 'steps', 'data' => ['heading' => 'How to start', 'intro' => 'It is easy', 'image' => $image('Steps photo'), 'items' => [['heading' => 'Get in touch', 'text' => 'Write to us'], ['heading' => 'Come and look', 'text' => null]], 'links' => $links, 'background' => 'white', 'anchor' => null]],
        ['type' => 'button_strip', 'data' => ['heading' => 'Give it as a gift', 'text' => 'Buy a voucher', 'links' => $links, 'background' => 'accent', 'anchor' => null]],
    ];
}

function renderBlocks(array $blocks, string $attributes = ''): string
{
    return Blade::render("<x-filament-cms::blocks :blocks=\"\$blocks\" {$attributes} />", ['blocks' => $blocks]);
}

test('every block can be saved, edited and saved again without changing', function () {
    signInWith('Manage Website Pages');
    $blocks = everyBlock();

    $page = Page::factory()->create(['content' => $blocks]);

    Livewire::test(EditPage::class, ['record' => $page->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->content)->toEqual($blocks);
});

test('every block shows what was entered', function (string $attributes) {
    expect(renderBlocks(everyBlock(), $attributes))->toContain(
        '>The Palatine</h1>', 'Afternoon tea', 'Step aboard', 'alt="Hero photo"', 'fetchpriority="high"',
        'Season', 'March to October', 'Saturdays', 'href="/dates"',
        'id="cards"', 'Pick one', 'alt="Card photo"', 'Drive an engine</h3>', '£480', 'Take the controls', 'Steam or diesel', '20 or more', 'Times are approximate',
        'id="groups"', 'alt="Groups photo"', '<strong>less</strong>',
        'Per person', 'alt="Buffet photo"', '£14.50', 'With salmon', 'Book ahead',
        'Before you book</h2>', 'Can I bring my dog?</summary>', 'Assistance dogs only',
        'href="tel:01629735318"', 'href="mailto:bookings@example.com"',
        'alt="First photo"', 'alt="Second photo"',
        '<ol', 'Get in touch', 'Write to us',
        'Give it as a gift', 'Buy a voucher', 'href="https://tickets.example.com"', 'Find us',
    );
})->with(['in a column' => '', 'full width' => 'full-width']);

test('blocks show without their optional parts', function (string $attributes) {
    $html = renderBlocks([
        ['type' => 'hero', 'data' => ['heading' => 'Plain hero']],
        ['type' => 'key_facts', 'data' => ['items' => [['value' => 'Schools', 'url' => '#schools'], ['label' => 'Seats', 'value' => '64']]]],
        ['type' => 'cards', 'data' => ['items' => [['heading' => 'Plain card']]]],
        ['type' => 'photo_text', 'data' => ['heading' => 'Lost photo', 'image' => ['library_image' => 999]]],
        ['type' => 'price_list', 'data' => ['items' => [['name' => 'Scone']]]],
        ['type' => 'questions', 'data' => ['items' => []]],
        ['type' => 'gallery', 'data' => ['images' => [['image' => null]]]],
        ['type' => 'steps', 'data' => ['items' => [['heading' => 'Plain step']]]],
        ['type' => 'button_strip', 'data' => ['heading' => 'Plain strip']],
        ['type' => 'contact_box', 'data' => ['heading' => 'Plain box']],
        ['type' => 'reusable_text', 'data' => ['reusable_text' => 999]],
    ], $attributes);

    expect($html)->toContain('Plain hero</h1>', '<ul', 'Plain card</h2>', 'Lost photo</h2>', 'Scone', 'Plain step</h2>', 'Plain strip', 'Plain box')
        ->not->toContain('<img', '<dl', 'cms-reusable-text');
})->with(['in a column' => '', 'full width' => 'full-width']);

test('formatting in text is kept but scripts are removed', function () {
    expect(renderBlocks([['type' => 'photo_text', 'data' => ['heading' => 'A & B <i>', 'text' => '<p>Fine <a href="/dates">link</a></p><script>alert(1)</script><p onclick="alert(2)">x</p>']]]))
        ->toContain('A &amp; B &lt;i&gt;', '<a href="/dates">link</a>')
        ->not->toContain('alert(');
});

test('at full width, original blocks share a centred column and custom blocks do not', function () {
    $text = fn (string $text): array => ['type' => 'heading', 'data' => ['text' => $text]];
    $strip = ['type' => 'button_strip', 'data' => ['heading' => 'Strip']];

    $html = renderBlocks([$text('One'), $text('Two'), $strip, ['type' => 'unknown', 'data' => []], $text('Three')], 'full-width');

    expect(substr_count($html, 'max-w-3xl space-y-4'))->toBe(2)
        ->and(strpos($html, 'One') < strpos($html, 'Strip') && strpos($html, 'Strip') < strpos($html, 'Three'))->toBeTrue();
});

test('a contact box sits beside the questions before it', function () {
    [$questions, $contact] = array_values(array_filter(everyBlock(), fn (array $block): bool => in_array($block['type'], ['questions', 'contact_box'])));

    $beside = renderBlocks([$questions, $contact], 'full-width');
    $alone = renderBlocks([$contact, $questions], 'full-width');

    expect(substr_count($beside, 'tel:01629735318'))->toBe(1)
        ->and($beside)->toContain('grid-cols-[2fr_1fr]')->not->toContain('class="cms-section @container scroll-mt-6 cms-contact')
        ->and(substr_count($alone, 'tel:01629735318'))->toBe(1)
        ->and($alone)->not->toContain('grid-cols-[2fr_1fr]');
});

test('links can go to web addresses, pages and places on a page', function (string $url, bool $isAllowed) {
    signInWith('Manage Website Pages');

    $form = Livewire::test(CreatePage::class)
        ->fillForm(['title' => 'Test', 'slug' => 'test', 'content' => [['type' => 'button_strip', 'data' => ['heading' => 'Test', 'background' => 'accent', 'links' => [['label' => 'Go', 'url' => $url]]]]]])
        ->call('create');

    expect($form->errors()->isEmpty())->toBe($isAllowed);
})->with([
    ['https://example.com/a?b=c', true],
    ['/tea-rooms', true],
    ['/', true],
    ['#schools', true],
    ['/group-bookings?enquiry=school-visit#enquiry-form-1', true],
    ['mailto:a@example.com', true],
    ['tel:01629735318', true],
    ['javascript:alert(1)', false],
    ['//example.com', false],
    ['example.com', false],
]);

test('the original image block is kept but no longer offered', function () {
    signInWith('Manage Website Pages');
    $content = [['type' => 'image', 'data' => ['image' => 'pages/old.jpg', 'alt' => 'Old photo', 'caption' => null]]];
    Storage::disk('cms')->put('pages/old.jpg', 'photo');
    $page = Page::factory()->create(['content' => $content]);

    Livewire::test(EditPage::class, ['record' => $page->id])
        ->assertFormFieldExists('content', function (Builder $builder): bool {
            expect(array_map(fn ($block) => $block->getName(), array_values($builder->getBlockPickerBlocks())))->toBe([
                'heading', 'rich_text', 'button',
                'hero', 'key_facts', 'cards', 'photo_text', 'price_list', 'questions', 'gallery', 'steps', 'button_strip', 'contact_box',
                'reusable_text', 'photo', 'opening_times',
            ]);

            return true;
        })
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->content)->toEqual($content);
});

test('a form can leave blocks out', function () {
    signInWith('Manage Website Pages');
    $builder = ContentBuilder::make('body')->exceptBlocks(['hero', 'photo'])->container(FilamentSchema::make(Livewire::test(CreatePage::class)->instance()));
    $names = array_map(fn ($block) => $block->getName(), $builder->getBlocks());

    expect($names)->toContain('cards', 'opening_times')->not->toContain('hero', 'photo');
});

test('images in blocks count as used', function () {
    Schema::create('events', function (Blueprint $table) {
        $table->id();
    });
    $page = Page::factory()->create(['content' => everyBlock()]);

    expect(array_values(ImageUsages::counts()))->toBe(array_fill(0, 7, 1))
        ->and(Image::first()->delete())->toBeFalse()
        ->and($page->hasHero())->toBeTrue();
});

test('news posts have the same blocks, apart from the hero', function () {
    signInWith('Manage Website News');
    FilamentCmsPlugin::get()->richNews();

    Livewire::test(CreateNewsPost::class)->assertFormFieldExists('content', function (Builder $builder): bool {
        expect(array_map(fn ($block) => $block->getName(), $builder->getBlocks()))
            ->toContain('gallery', 'questions', 'reusable_text', 'opening_times')
            ->not->toContain('hero');

        return true;
    });
});
