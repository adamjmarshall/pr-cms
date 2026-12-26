<?php

use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\EditNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\CreatePage;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\EditPage;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Previews;
use AdamMarshall\FilamentCms\Tests\Event;
use AdamMarshall\FilamentCms\Tests\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('unsaved page changes can be previewed without saving them', function (?string $publishedAt) {
    signInWith('Manage Website Pages');
    $page = Page::factory()->create(['title' => 'Saved title', 'published_at' => $publishedAt]);
    Page::factory()->create(['title' => 'Child page', 'parent_id' => $page->id]);
    $saved = $page->fresh()->getAttributes();

    $form = Livewire::test(EditPage::class, ['record' => $page->getKey()])
        ->fillForm([
            'title' => 'Unsaved title',
            'content' => [['type' => 'rich_text', 'data' => ['body' => '<p>Unsaved <strong>text</strong></p>']]],
        ]);

    $this->get(previewUrl($form))
        ->assertOk()
        ->assertSee('Unsaved title')
        ->assertSee('<p>Unsaved <strong>text</strong></p>', false)
        ->assertSee('Child page')
        ->assertDontSee('Saved title');

    expect($page->fresh()->getAttributes())->toBe($saved);

    $form->call('save')->assertHasNoFormErrors();
    expect($page->fresh()->title)->toBe('Unsaved title');
})->with([
    'draft' => [null],
    'published' => ['2026-01-01 09:00:00'],
    'scheduled' => ['2099-01-01 09:00:00'],
]);

test('the admin bar is not shown in previews', function () {
    signInWith('Manage Website Pages');
    FilamentCmsPlugin::get()->previewPagesUsing(fn (Page $page) => view('test::website', ['editing' => $page]));

    $form = Livewire::test(EditPage::class, ['record' => Page::factory()->create()->getKey()]);

    $this->get(previewUrl($form))->assertOk()->assertSee('Website')->assertDontSee('Copy page');
});

test('a page can be previewed before it is created', function () {
    signInWith('Manage Website Pages');
    Page::factory()->create(['title' => 'Unrelated page']);

    $form = Livewire::test(CreatePage::class)->fillForm(['title' => 'Brand new', 'slug' => 'brand-new']);

    $this->get(previewUrl($form))->assertOk()->assertSee('Brand new')->assertDontSee('Unrelated page');

    expect(Page::count())->toBe(1);
});

test('new images show in the preview and are kept when the page is saved', function () {
    signInWith('Manage Website Pages');
    $page = Page::factory()->create();

    $form = Livewire::test(EditPage::class, ['record' => $page->getKey()])
        ->fillForm(['image' => UploadedFile::fake()->image('engine.jpg')]);

    $response = $this->get(previewUrl($form))->assertOk();
    [$image] = Storage::disk('cms')->files('pages');
    $response->assertSee(Storage::disk('cms')->url($image), false);
    expect($page->fresh()->image)->toBeNull();

    $form->call('save')->assertHasNoFormErrors();
    expect($page->fresh()->image)->toBe($image);
});

test('an invalid form shows its errors instead of a preview', function () {
    signInWith('Manage Website Pages');

    Livewire::test(CreatePage::class)
        ->fillForm(['title' => ''])
        ->mountAction('preview')
        ->assertHasFormErrors(['title' => 'required'])
        ->assertActionNotMounted('preview');
});

test('previews are private to the editor who made them', function () {
    signInWith('Manage Website Pages');
    $url = previewUrl(Livewire::test(EditPage::class, ['record' => Page::factory()->create()->getKey()]));

    $this->actingAs(User::create(['name' => 'Other', 'email' => 'other@example.com', 'password' => 'secret']));
    $this->get($url)->assertNotFound();

    auth()->logout();
    $this->get($url)->assertNotFound();
});

test('previews need permission to manage pages and expire', function () {
    signInWith('Manage Website Pages');
    $url = previewUrl(Livewire::test(EditPage::class, ['record' => Page::factory()->create()->getKey()]));

    Gate::define('Manage Website Pages', fn (User $user) => false);
    $this->get($url)->assertForbidden();

    Gate::define('Manage Website Pages', fn (User $user) => true);
    $this->get($url)->assertOk();

    $this->travel(61)->minutes();
    $this->get($url)->assertNotFound();
});

test('the button is hidden until the website says how to render that type of content', function () {
    signInWith('Manage Website Pages', 'Manage Website News');
    $page = Page::factory()->create();

    Livewire::test(EditPage::class, ['record' => $page->getKey()])->assertActionVisible('preview');

    FilamentCmsPlugin::get()->previewPagesUsing(null);
    Livewire::test(EditPage::class, ['record' => $page->getKey()])->assertActionHidden('preview');
    Livewire::test(CreateNewsPost::class)->assertActionVisible('preview');
});

test('unsaved news post changes can be previewed without saving them', function (?string $publishedAt) {
    signInWith('Manage Website News');
    $post = NewsPost::factory()->create(['title' => 'Saved title', 'published_at' => $publishedAt]);
    $saved = $post->fresh()->getAttributes();

    $form = Livewire::test(EditNewsPost::class, ['record' => $post->getKey()])
        ->fillForm(['title' => 'Unsaved title', 'body' => '<p>Unsaved <strong>text</strong></p>']);

    $this->get(previewUrl($form))
        ->assertOk()
        ->assertSee('Unsaved title')
        ->assertSee('<p>Unsaved <strong>text</strong></p>', false)
        ->assertDontSee('Saved title');

    expect($post->fresh()->getAttributes())->toBe($saved);
})->with([
    'draft' => [null],
    'published' => ['2026-01-01 09:00:00'],
    'scheduled' => ['2099-01-01 09:00:00'],
]);

test('a news post can be previewed before it is created', function () {
    signInWith('Manage Website News');

    $form = Livewire::test(CreateNewsPost::class)->fillForm(['title' => 'Brand new', 'slug' => 'brand-new']);

    $this->get(previewUrl($form))->assertOk()->assertSee('Brand new');

    expect(NewsPost::count())->toBe(0);
});

test('news previews need permission to manage news, not pages', function () {
    signInWith('Manage Website News');
    $url = previewUrl(Livewire::test(EditNewsPost::class, ['record' => NewsPost::factory()->create()->getKey()]));

    Gate::define('Manage Website News', fn (User $user) => false);
    Gate::define('Manage Website Pages', fn (User $user) => true);
    $this->get($url)->assertForbidden();
});

test('saved content can be previewed in apps that use strict models', function (string $form, string $model) {
    signInWith('Manage Website Pages', 'Manage Website News');
    $record = $model::factory()->create();
    Model::shouldBeStrict();

    try {
        $this->get(previewUrl(Livewire::test($form, ['record' => $record->getKey()])->fillForm(['title' => 'Unsaved title'])))
            ->assertOk()
            ->assertSee('Unsaved title');
    } finally {
        Model::shouldBeStrict(false);
    }
})->with([
    'page' => [EditPage::class, Page::class],
    'news post' => [EditNewsPost::class, NewsPost::class],
]);

test('a website can preview its own models, if their policy allows it', function () {
    signInWith();
    $event = new class extends Event
    {
        protected $table = 'events';

        protected $fillable = ['title'];
    };
    $url = Filament::getCurrentPanel()->route('filament-cms.preview', [
        'token' => Previews::store($event::class, null, ['title' => 'Gala', 'id' => 5]),
    ]);

    $this->get($url)->assertForbidden();

    Gate::define('viewAny', fn (User $user, string $model): bool => $model === $event::class);
    $this->get($url)->assertNotFound();

    FilamentCmsPlugin::get()->previewUsing($event::class, fn (Event $event): string => "Preview of {$event->title}");
    $this->get($url)->assertOk()->assertSee('Preview of Gala');
});
