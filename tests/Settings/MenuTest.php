<?php

use AdamMarshall\FilamentCms\Filament\Pages\ManageMenus;
use AdamMarshall\FilamentCms\Models\Menu;
use AdamMarshall\FilamentCms\Models\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function saveMenu(array ...$items): void
{
    Menu::create(['location' => 'header', 'items' => $items]);
}

function pageItem(Page $page, array $extra = []): array
{
    return ['type' => 'page', 'page_id' => $page->id, 'label' => null, ...$extra];
}

test('a menu links to pages, routes and any address', function () {
    $parent = Page::factory()->create(['title' => 'Visit', 'slug' => 'visit']);
    $child = Page::factory()->create(['title' => 'Tea Rooms', 'slug' => 'tea', 'parent_id' => $parent->id]);

    saveMenu(
        pageItem($parent, ['children' => [pageItem($child), pageItem($child, ['label' => 'Cakes'])]]),
        ['type' => 'route', 'route' => 'calendar', 'label' => 'Dates'],
        ['type' => 'url', 'url' => 'https://tickets.example.org', 'label' => 'Tickets'],
    );

    $items = Menu::items('header');

    expect($items->map(fn ($item) => [$item->label, $item->url])->all())->toBe([
        ['Visit', url('visit')], ['Dates', url('calendar')], ['Tickets', 'https://tickets.example.org'],
    ])->and($items[0]->children->map(fn ($item) => [$item->label, $item->url])->all())->toBe([
        ['Tea Rooms', url('visit/tea')], ['Cakes', url('visit/tea')],
    ]);
});

test('unpublished and deleted pages are left out with anything beneath them', function () {
    $live = Page::factory()->create();
    $draft = Page::factory()->create(['published_at' => null]);
    $scheduled = Page::factory()->create(['published_at' => now()->addDay()]);
    $deleted = Page::factory()->create();
    $deleted->delete();

    saveMenu(
        pageItem($draft, ['children' => [pageItem($live)]]),
        pageItem($scheduled),
        pageItem($deleted),
        pageItem($live, ['children' => [pageItem($draft), pageItem($live)]]),
    );

    $items = Menu::items('header');
    expect($items)->toHaveCount(1)->and($items[0]->children)->toHaveCount(1);
});

test('headings are left out once nothing is beneath them', function () {
    $page = Page::factory()->create();
    saveMenu(['type' => 'heading', 'label' => 'Support', 'children' => [pageItem($page)]]);

    expect(Menu::items('header')[0]->url)->toBeNull();

    $page->update(['published_at' => null]);
    expect(Menu::items('header'))->toBeEmpty();
});

test('routes that are missing, not offered or need parameters are left out', function () {
    saveMenu(...array_map(
        fn (string $route) => ['type' => 'route', 'route' => $route, 'label' => $route],
        ['gone', 'event', 'secret', 'calendar'],
    ));

    expect(Menu::items('header')->pluck('label')->all())->toBe(['calendar']);
});

test('an empty menu has no items, and an unknown location is an error', function () {
    expect(Menu::items('footer'))->toBeEmpty();
    Menu::items('sidebar');
})->throws(InvalidArgumentException::class);

test('a menu takes the same number of queries however long it is', function () {
    $parent = Page::factory()->create();
    saveMenu(...Page::factory()->count(5)->create(['parent_id' => $parent->id])->map(fn ($page) => pageItem($page)));

    DB::enableQueryLog();
    expect(Menu::items('header'))->toHaveCount(5)->and(DB::getQueryLog())->toHaveCount(3);
});

test('editors arrange menus', function () {
    signInWith('Manage Website Settings');
    $page = Page::factory()->create(['title' => 'Our railway']);

    Livewire::test(ManageMenus::class)
        ->assertOk()
        ->fillForm(['header' => [
            ['type' => 'page', 'page_id' => $page->id, 'children' => [
                ['type' => 'url', 'url' => '/history', 'label' => 'History'],
            ]],
            ['type' => 'heading', 'label' => 'More', 'children' => [
                ['type' => 'route', 'route' => 'calendar', 'label' => 'Dates'],
            ]],
        ]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Menu::items('header')->pluck('label')->all())->toBe(['Our railway', 'More'])
        ->and(Menu::items('header')[0]->children[0]->url)->toBe('/history')
        ->and(Menu::items('footer'))->toBeEmpty();

    // Saving what was loaded changes nothing.
    $before = Menu::where('location', 'header')->sole()->items;
    Livewire::test(ManageMenus::class)->call('save')->assertHasNoFormErrors();
    expect(Menu::where('location', 'header')->sole()->items)->toBe($before);
});

test('unsafe addresses are refused', function (string $url) {
    signInWith('Manage Website Settings');

    Livewire::test(ManageMenus::class)
        ->fillForm(['header' => [['type' => 'url', 'url' => $url, 'label' => 'Bad']]])
        ->call('save')
        ->assertHasFormErrors();

    expect(Menu::count())->toBe(0);
})->with(['javascript:alert(1)', '//example.org', '/\\example.org', 'visit', 'https://']);

test('menus need the settings permission', function () {
    signInWith('Manage Website Pages');
    Livewire::test(ManageMenus::class)->assertForbidden();
});
