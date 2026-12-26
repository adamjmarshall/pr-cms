<?php

use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Document;
use AdamMarshall\FilamentCms\Models\Link;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Tests\Event;
use AdamMarshall\FilamentCms\Tests\User;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

/**
 * Loads a page of the website, where no panel is current.
 */
function website(Model|string|null $editing = null): TestResponse
{
    Filament::setCurrentPanel(null);
    Route::middleware('web')->get('website', fn () => view('test::website', ['editing' => $editing]));

    return test()->get('website')->assertOk()->assertSee('Website');
}

test('visitors do not see the bar', function () {
    website(Page::factory()->create())->assertDontSee('Dashboard');
});

test('users who cannot manage any content do not see the bar, even if they can open the panel', function () {
    signInWith();

    website(Page::factory()->create())->assertDontSee('Dashboard');
});

test('users who cannot open the panel do not see the bar', function () {
    signInWith('Manage Website Pages');
    $this->actingAs(new class(['id' => 1]) extends User
    {
        protected $table = 'users';

        public function canAccessPanel(Panel $panel): bool
        {
            return false;
        }
    });

    website(Page::factory()->create())->assertDontSee('Dashboard');
});

test('pages and news posts can be edited and copied', function (string $model, string $path, string $noun) {
    signInWith('Manage Website Pages', 'Manage Website News');
    $record = $model::factory()->create();

    website($record)
        ->assertSee('href="'.url('admin').'"', false)
        ->assertSee(url("admin/{$path}/{$record->id}/edit"))
        ->assertSee("Edit {$noun}")
        ->assertSee(url("admin/{$path}/{$record->id}/copy"))
        ->assertSee("Copy {$noun}")
        ->assertSee(url('admin/logout'));
})->with([
    [Page::class, 'pages', 'page'],
    [NewsPost::class, 'news-posts', 'post'],
]);

test('lists link to where their items are edited', function (string $model, string $path, string $label) {
    signInWith('Manage Website News', 'Manage Website Documents', 'Manage Website Links');

    website($model)
        ->assertSee('href="'.url("admin/{$path}").'"', false)
        ->assertSee($label)
        ->assertDontSee('/copy');
})->with([
    [NewsPost::class, 'news-posts', 'Edit news'],
    [Document::class, 'documents', 'Edit documents'],
    [Link::class, 'links', 'Edit links'],
]);

test('the edit and copy buttons need something to edit and permission to do so', function () {
    signInWith('Manage Website News');

    website()->assertSee('Dashboard')->assertDontSee('Edit')->assertDontSee('Copy');
    website(Page::factory()->create())->assertSee('Dashboard')->assertDontSee('Edit')->assertDontSee('Copy');
    website(Page::class)->assertSee('Dashboard')->assertDontSee('Edit');
});

test('copying a page makes a draft and opens it for editing', function () {
    signInWith('Manage Website Pages');
    $page = Page::factory()->create(['title' => 'About Us', 'slug' => 'about-us', 'content' => [
        ['type' => 'heading', 'data' => ['text' => 'Our story', 'level' => 'h2']],
    ]]);

    $response = $this->post("admin/pages/{$page->id}/copy");

    $copy = Page::where('slug', 'about-us-copy')->sole();
    $response->assertRedirect(url("admin/pages/{$copy->id}/edit"));

    expect($copy->title)->toBe('About Us (copy)')
        ->and($copy->content)->toBe($page->content)
        ->and($copy->published_at)->toBeNull()
        ->and($page->fresh()->published_at)->not->toBeNull();

    $this->post("admin/pages/{$page->id}/copy");
    expect(Page::where('slug', 'about-us-copy-2')->exists())->toBeTrue();
});

test('copying a news post makes a draft and opens it for editing', function () {
    signInWith('Manage Website News');
    $post = NewsPost::factory()->create(['slug' => 'track-laid']);

    $response = $this->post("admin/news-posts/{$post->id}/copy");

    $copy = NewsPost::where('slug', 'track-laid-copy')->sole();
    $response->assertRedirect(url("admin/news-posts/{$copy->id}/edit"));

    expect($copy->body)->toBe($post->body)->and($copy->published_at)->toBeNull();
});

test('copying needs permission to manage that content', function () {
    signInWith('Manage Website News');
    $page = Page::factory()->create();

    $this->post("admin/pages/{$page->id}/copy")->assertForbidden();

    expect(Page::count())->toBe(1);
});

test('a website can add its own models', function () {
    signInWith('Manage Website News');
    FilamentCmsPlugin::get()->adminBar([Event::class => PageResource::class]);
    $event = (new Event)->forceFill(['id' => 5]);

    website($event)->assertDontSee('Edit');

    Gate::define('viewAny', fn (User $user, mixed $model = null): bool => true);
    Gate::define('update', fn (User $user, mixed $model = null): bool => true);

    website($event)->assertSee(url('admin/pages/5/edit'))->assertSee('Edit page')->assertDontSee('Copy');
    website(Event::class)->assertSee('href="'.url('admin/pages').'"', false)->assertSee('Edit pages');
});
