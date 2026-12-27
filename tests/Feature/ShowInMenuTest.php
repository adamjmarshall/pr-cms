<?php

use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\CreatePage;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\EditPage;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\ListPages;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Page;
use Livewire\Livewire;

beforeEach(fn () => signInWith('Manage Website Pages'));

test('editors choose whether a page is shown in the menu', function () {
    Livewire::test(ListPages::class)->assertTableColumnVisible('show_in_menu');

    Livewire::test(CreatePage::class)
        ->assertFormFieldVisible('show_in_menu')
        ->assertFormSet(['show_in_menu' => true])
        ->fillForm(['title' => 'Visit', 'slug' => 'visit', 'show_in_menu' => false])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::sole();
    expect($page->show_in_menu)->toBeFalse();

    Livewire::test(EditPage::class, ['record' => $page->id])
        ->assertFormFieldVisible('show_in_menu')
        ->fillForm(['show_in_menu' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->show_in_menu)->toBeTrue();
});

test('menus do not hide the switch by themselves', function () {
    FilamentCmsPlugin::get()->menus(['footer' => 'Footer']);

    Livewire::test(ListPages::class)->assertTableColumnVisible('show_in_menu');
    Livewire::test(CreatePage::class)->assertFormFieldVisible('show_in_menu');
});

test('websites can hide the switch without changing what is stored', function (bool $stored) {
    FilamentCmsPlugin::get()->hideShowInMenu();
    $page = Page::factory()->create(['show_in_menu' => $stored]);

    Livewire::test(ListPages::class)
        ->assertCanSeeTableRecords([$page])
        ->assertTableColumnHidden('show_in_menu')
        ->assertDontSee('Show in menu');

    Livewire::test(EditPage::class, ['record' => $page->id])
        ->assertFormFieldHidden('show_in_menu')
        ->assertDontSee('Show in menu')
        ->fillForm(['title' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh())->title->toBe('Renamed')->show_in_menu->toBe($stored);
})->with(['on' => true, 'off' => false]);

test('pages created without the switch get the default', function () {
    FilamentCmsPlugin::get()->hideShowInMenu();

    Livewire::test(CreatePage::class)
        ->assertFormFieldHidden('show_in_menu')
        ->fillForm(['title' => 'Visit', 'slug' => 'visit'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Page::sole()->show_in_menu)->toBeTrue();
});
