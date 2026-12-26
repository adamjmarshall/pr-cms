<?php

use AdamMarshall\FilamentCms\Filament\Resources\Documents\Pages\CreateDocument;
use AdamMarshall\FilamentCms\Filament\Resources\Documents\Pages\ListDocuments;
use AdamMarshall\FilamentCms\Filament\Resources\Links\Pages\CreateLink;
use AdamMarshall\FilamentCms\Filament\Resources\Links\Pages\ListLinks;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\ListNewsPosts;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\CreatePage;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\EditPage;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\ListPages;
use AdamMarshall\FilamentCms\Models\Document;
use AdamMarshall\FilamentCms\Models\Link;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Tests\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('each area needs its own permission', function (string $listPage, string $permission, string $model) {
    signInWith();
    Livewire::test($listPage)->assertForbidden();

    Gate::define($permission, fn (User $user) => true);
    $records = $model::factory()->count(2)->create();
    Livewire::test($listPage)->assertOk()->assertCanSeeTableRecords($records);
})->with([
    'pages' => [ListPages::class, 'Manage Website Pages', Page::class],
    'news' => [ListNewsPosts::class, 'Manage Website News', NewsPost::class],
    'documents' => [ListDocuments::class, 'Manage Website Documents', Document::class],
    'links' => [ListLinks::class, 'Manage Website Links', Link::class],
]);

test('permission names can be changed in config', function () {
    config(['filament-cms.permissions.pages' => 'edit-site']);

    signInWith('Manage Website Pages');
    Livewire::test(ListPages::class)->assertForbidden();

    Gate::define('edit-site', fn (User $user) => true);
    Livewire::test(ListPages::class)->assertOk();
});

test('pages are built from blocks', function () {
    signInWith('Manage Website Pages');

    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => 'Volunteering',
            'slug' => 'volunteering',
            'content' => [
                ['type' => 'heading', 'data' => ['text' => 'Join us', 'level' => 'h2']],
                ['type' => 'button', 'data' => ['label' => 'Apply', 'url' => 'https://example.com']],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(collect(Page::sole()->content)->pluck('type')->all())->toBe(['heading', 'button']);
});

test('websites can add their own page blocks', function () {
    signInWith('Manage Website Pages');

    $form = Livewire::test(CreatePage::class)
        ->assertSee('Opening times')
        ->fillForm([
            'title' => 'Visit',
            'slug' => 'visit',
            'content' => [['type' => 'opening_times', 'data' => ['season' => '']]],
        ])
        ->call('create')
        ->assertHasFormErrors();

    $form->fillForm(['content' => [['type' => 'opening_times', 'data' => ['season' => 'Summer']]]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Page::sole()->content)->toBe([['type' => 'opening_times', 'data' => ['season' => 'Summer']]]);
});

test('pages can not use slugs the website reserves', function () {
    config(['filament-cms.reserved_slugs' => ['news']]);
    signInWith('Manage Website Pages');

    Livewire::test(CreatePage::class)
        ->fillForm(['title' => 'News', 'slug' => 'news'])
        ->call('create')
        ->assertHasFormErrors(['slug']);

    Livewire::test(CreatePage::class)
        ->fillForm(['title' => 'About Us', 'slug' => 'about-us'])
        ->call('create')
        ->assertHasNoFormErrors();
});

test('pages can be edited', function () {
    signInWith('Manage Website Pages');
    $page = Page::factory()->create();

    Livewire::test(EditPage::class, ['record' => $page->getKey()])
        ->fillForm(['title' => 'Renamed', 'slug' => 'renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->slug)->toBe('renamed');
});

test('news posts and links can be created', function () {
    signInWith('Manage Website News', 'Manage Website Links');

    Livewire::test(CreateNewsPost::class)
        ->fillForm(['title' => 'Track laid', 'slug' => 'track-laid', 'body' => '<p>Hello</p>'])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(CreateLink::class)
        ->fillForm(['title' => 'Example', 'url' => 'https://example.com'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(NewsPost::query()->published()->sole()->title)->toBe('Track laid')
        ->and(Link::sole()->url)->toBe('https://example.com');
});

test('documents are uploaded to the configured disk', function () {
    config(['filament-cms.disk' => 'website']);
    Storage::fake('website');
    signInWith('Manage Website Documents');

    Livewire::test(CreateDocument::class)
        ->fillForm(['title' => 'Safety policy', 'file' => UploadedFile::fake()->create('policy.pdf', 10, 'application/pdf')])
        ->call('create')
        ->assertHasNoFormErrors();

    Storage::disk('website')->assertExists(Document::sole()->file);
});
