<?php

use AdamMarshall\FilamentCms\Content\ReusableTextUsages;
use AdamMarshall\FilamentCms\Filament\Forms\ReusableTextSelect;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\CreatePage;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\EditPage;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Pages\CreateReusableText;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Pages\EditReusableText;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Pages\ListReusableTexts;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\ReusableTextResource;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Models\ReusableText;
use AdamMarshall\FilamentCms\Tests\Event;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

function pageWithText(ReusableText $text, array $attributes = []): Page
{
    return Page::factory()->create([
        'content' => [['type' => 'reusable_text', 'data' => ['reusable_text' => $text->id, 'show_title' => true, 'background' => 'white', 'anchor' => null]]],
        ...$attributes,
    ]);
}

test('only page editors can manage reusable text', function (string $permission, bool $isAllowed) {
    signInWith($permission);
    $text = ReusableText::factory()->create();

    foreach (['viewAny' => ReusableText::class, 'create' => ReusableText::class, 'update' => $text, 'delete' => $text] as $ability => $on) {
        expect(Gate::allows($ability, $on))->toBe($isAllowed);
    }

    $response = $this->get(ReusableTextResource::getUrl());
    $isAllowed ? $response->assertOk() : $response->assertForbidden();
})->with([
    ['Manage Website Pages', true],
    ['Manage Website News', false],
]);

test('reusable text can be written and changed', function () {
    signInWith('Manage Website Pages');

    Livewire::test(CreateReusableText::class)
        ->fillForm(['title' => 'Can I change or cancel?', 'note' => 'Santa', 'body' => '<p>Until late November</p>'])
        ->call('create')
        ->assertHasNoFormErrors();

    $text = ReusableText::sole();
    expect($text->label())->toBe('Can I change or cancel? (Santa)');

    Livewire::test(EditReusableText::class, ['record' => $text->id])
        ->assertSee('Not used anywhere yet')
        ->fillForm(['body' => '<p>Until December</p>'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($text->refresh()->body)->toBe('<p>Until December</p>');
});

test('one text shows in blocks and as a question', function () {
    $text = ReusableText::factory()->create(['title' => 'Can I bring a dog?', 'note' => 'Secret note', 'body' => '<p>Assistance dogs only</p>']);
    $render = fn (string $type, array $data): string => Blade::render('<x-filament-cms::blocks :blocks="$blocks" />', ['blocks' => [['type' => $type, 'data' => $data]]]);

    expect($render('reusable_text', ['reusable_text' => $text->id]))
        ->toContain('Can I bring a dog?</h2>', 'Assistance dogs only')->not->toContain('Secret note')
        ->and($render('reusable_text', ['reusable_text' => $text->id, 'show_title' => false]))
        ->toContain('Assistance dogs only')->not->toContain('Can I bring a dog?')
        ->and($render('questions', ['items' => [['question' => 'Written here', 'answer' => '<p>Yes</p>'], ['reusable_text' => $text->id], ['reusable_text' => 999]]]))
        ->toContain('Written here</summary>', 'Can I bring a dog?</summary>', 'Assistance dogs only');

    $text->update(['body' => '<p>All dogs welcome</p>']);

    expect($render('reusable_text', ['reusable_text' => $text->id]))->toContain('All dogs welcome');
});

test('a question can be written there or chosen from reusable text', function () {
    signInWith('Manage Website Pages');
    $text = ReusableText::factory()->create();
    $create = fn (string $slug, array $item) => Livewire::test(CreatePage::class)
        ->fillForm(['title' => 'Test', 'slug' => $slug, 'content' => [['type' => 'questions', 'data' => ['background' => 'white', 'items' => [$item]]]]])
        ->call('create');

    $create('chosen', ['reusable_text' => $text->id])->assertHasNoFormErrors();
    expect(Page::sole()->content[0]['data']['items'])->toBe([['reusable_text' => $text->id]]);

    expect($create('neither', ['reusable_text' => null, 'question' => null, 'answer' => null])->errors()->count())->toBe(2);
    expect($create('missing', ['reusable_text' => 999])->errors()->isEmpty())->toBeFalse();
    $create('written', ['question' => 'Why?', 'answer' => '<p>Because</p>'])->assertHasNoFormErrors();
});

test('a question changed from reusable text to one written there needs an answer', function () {
    signInWith('Manage Website Pages');
    $text = ReusableText::factory()->create();
    $page = Page::factory()->create(['content' => [['type' => 'questions', 'data' => ['background' => 'white', 'items' => [['reusable_text' => $text->id]]]]]]);

    $form = Livewire::test(EditPage::class, ['record' => $page->id]);
    $block = array_key_first($form->get('data.content'));
    $item = "data.content.{$block}.data.items.".array_key_first($form->get("data.content.{$block}.data.items"));

    $form->set("{$item}.reusable_text", null)
        ->set("{$item}.question", 'Why?')
        ->call('save')
        ->assertHasErrors(["{$item}.answer"]);
});

test('text in use cannot be deleted, and editors see where it is', function () {
    signInWith('Manage Website Pages');
    $text = ReusableText::factory()->create();
    $unused = ReusableText::factory()->create();
    pageWithText($text, ['title' => 'Draft page', 'published_at' => null]);
    Page::factory()->create(['title' => 'Questions page', 'content' => [['type' => 'questions', 'data' => ['items' => [['reusable_text' => $text->id], ['reusable_text' => $text->id]]]]]]);

    Livewire::test(ListReusableTexts::class)
        ->assertTableColumnStateSet('uses', '2 places', $text)
        ->assertTableColumnStateSet('uses', 'Not used', $unused);

    Livewire::test(EditReusableText::class, ['record' => $text->id])
        ->assertSee(['Draft page', 'Questions page'])
        ->mountAction('delete')
        ->assertMountedActionModalSee(['This text is in use', 'Draft page', 'Questions page'])
        ->callMountedAction();

    expect($text->delete())->toBeFalse()
        ->and($text->fresh())->not->toBeNull();

    Livewire::test(EditReusableText::class, ['record' => $unused->id])->callAction('delete');
    expect($unused->fresh())->toBeNull();
});

test('a website is told to list its own models that use reusable text', function () {
    ReusableTextSelect::make()->container(Schema::make(Livewire::test(CreatePage::class)->instance())->model(Event::class))->getOptions();
})->throws(LogicException::class, 'reusableText(usedIn:');

test('reusable text is searched for in pages and news', function () {
    expect(ReusableTextUsages::models())->toHaveCount(2);
});
