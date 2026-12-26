<?php

use AdamMarshall\FilamentCms\Filament\Forms\ImagePicker;
use AdamMarshall\FilamentCms\Filament\Resources\NewsCategories\Pages\ManageNewsCategories;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\EditNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\ListNewsPosts;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Images\ImageUsages;
use AdamMarshall\FilamentCms\Models\Image;
use AdamMarshall\FilamentCms\Models\NewsCategory;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\News\Film;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function heading(string $text, string $level = 'h2'): array
{
    return ['type' => 'heading', 'data' => ['text' => $text, 'level' => $level]];
}

function text(string $html): array
{
    return ['type' => 'rich_text', 'data' => ['body' => $html]];
}

test('a post is written with a category, author, lead photo, film and page blocks', function () {
    signInWith('Manage Website News');
    $category = NewsCategory::factory()->create(['name' => 'Newsletters', 'singular_name' => 'Newsletter']);
    $image = Image::factory()->create(['alt' => 'Green engine', 'caption' => 'At home']);

    $form = Livewire::test(CreateNewsPost::class)
        ->assertSee('Opening times') // The website's own blocks.
        ->fillForm(['title' => 'Peckett', 'slug' => 'peckett'])
        ->call('create')
        ->assertHasFormErrors(['category_id' => 'required'])
        ->fillForm([
            'category_id' => $category->id,
            'author' => 'Matt, Station Master',
            'lead_photo' => ['library_image' => $image->id, 'alt' => null, 'caption' => 'At Rowsley'],
            'film_url' => 'javascript:alert(1)',
            'link_url' => '/somewhere',
            'content' => [heading('One'), text('<p>Hello</p>'), ['type' => 'button', 'data' => ['label' => 'Go', 'url' => 'https://example.com']]],
        ])
        ->call('create')
        ->assertHasFormErrors(['film_url', 'link_url'])
        ->fillForm(['film_url' => 'https://youtu.be/0ynZ_kgoIMA', 'link_url' => 'https://example.org/story']);

    $this->get(previewUrl($form))
        ->assertOk()
        ->assertSee('Newsletter, by Matt, Station Master')
        ->assertSee('alt="Green engine"', false)
        ->assertSee('At Rowsley')
        ->assertSee('<h2 id="one"', false)
        ->assertSee('youtube-nocookie.com/embed/0ynZ_kgoIMA');
    expect(NewsPost::count())->toBe(0);

    $form->call('create')->assertHasNoFormErrors();
    $post = NewsPost::sole();

    expect($post)
        ->category->id->toBe($category->id)
        ->author->toBe('Matt, Station Master')
        ->link_url->toBe('https://example.org/story')
        ->body->toBeNull()
        ->and(array_column($post->content, 'type'))->toBe(['heading', 'rich_text', 'button'])
        ->and($post->leadPhoto()->caption())->toBe('At Rowsley')
        ->and(ImageUsages::for($image))->toHaveCount(1)
        ->and($image->delete())->toBeFalse();
});

test('posts written before blocks were turned on still show, and open as one text block', function () {
    signInWith('Manage Website News');
    $category = NewsCategory::factory()->create();
    $body = '<h2>First</h2><p>Existing <strong>text</strong></p>';
    $post = NewsPost::factory()->create(['body' => $body, 'image' => 'news/old.jpg']);
    Storage::disk('cms')->put('news/old.jpg', 'photo');

    expect(Blade::render('<x-filament-cms::blocks :blocks="$post->contentBlocks()" />', ['post' => $post]))
        ->toContain('<h2 id="first">First</h2><p>Existing <strong>text</strong></p>');

    $form = Livewire::test(EditNewsPost::class, ['record' => $post->id])->assertFormFieldVisible('image');
    [$key] = array_keys($form->get('data.content'));
    expect($form->get("data.content.{$key}.type"))->toBe('rich_text');

    $form->fillForm(['category_id' => $category->id])->call('save')->assertHasNoFormErrors();
    $post->refresh();
    expect($post->content)->toBe([text($body)])
        ->and($post->body)->toBe($body)
        ->and($post->image)->toBe('news/old.jpg');

    $form = Livewire::test(EditNewsPost::class, ['record' => $post->id])
        ->fillForm(['content' => []])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($post->fresh()->contentBlocks())->toBe([]);
});

test('the photo upload is only offered when there is no library or the post already has one', function () {
    signInWith('Manage Website News');
    Livewire::test(CreateNewsPost::class)->assertFormFieldHidden('image')->assertFormFieldVisible('lead_photo');

    FilamentCmsPlugin::get()->imageLibrary(false);
    // The website's own block in these tests has a picker, which needs the library.
    FilamentCmsPlugin::get()->pageBlocks(null);

    $form = Livewire::test(CreateNewsPost::class)->assertFormFieldVisible('image');
    expect(collect($form->instance()->form->getFlatFields(withHidden: true))->contains(fn ($field) => $field instanceof ImagePicker))->toBeFalse();
});

test('editors manage categories', function () {
    signInWith('Manage Website News');

    $page = Livewire::test(ManageNewsCategories::class)
        ->callAction('create', ['name' => 'Newsletters', 'singular_name' => 'Newsletter'])
        ->assertHasNoFormErrors()
        ->callAction('create', ['name' => 'Association'])
        ->assertHasNoFormErrors()
        ->callAction('create', ['name' => 'Association'])
        ->assertHasFormErrors(['name' => 'unique'])
        ->unmountAction();
    [$newsletters, $association] = NewsCategory::query()->ordered()->get();

    expect([$newsletters->name, $newsletters->slug, $newsletters->label()])->toBe(['Newsletters', 'newsletters', 'Newsletter'])
        ->and($association->label())->toBe('Association');

    $page->call('reorderTable', [$association->id, $newsletters->id]);
    expect(NewsCategory::query()->ordered()->pluck('name')->all())->toBe(['Association', 'Newsletters']);

    $page->callAction(TestAction::make('edit')->table($newsletters), ['name' => 'Bulletins']);
    expect($newsletters->fresh())->name->toBe('Bulletins')->slug->toBe('newsletters');

    $post = NewsPost::factory()->create(['category_id' => $newsletters->id]);
    $page->mountAction(TestAction::make('delete')->table($newsletters))->assertMountedActionModalSee('This category is in use')->unmountAction();
    expect($newsletters->delete())->toBeFalse();

    $post->delete();
    $page->callAction(TestAction::make('delete')->table($newsletters));
    expect(NewsCategory::query()->pluck('name')->all())->toBe(['Association']);
});

test('categories need permission to manage news', function () {
    signInWith('Manage Website Pages');
    Livewire::test(ManageNewsCategories::class)->assertForbidden();
});

test('a category can be added while writing a post', function () {
    signInWith('Manage Website News');

    Livewire::test(CreateNewsPost::class)
        ->callAction(TestAction::make('createOption')->schemaComponent('category_id'), ['name' => 'Behind the scenes'])
        ->assertHasNoFormErrors()
        ->assertFormSet(['category_id' => NewsCategory::sole()->id]);
});

test('posts are listed by category', function () {
    signInWith('Manage Website News');
    [$news, $other] = NewsCategory::factory()->count(2)->create();
    $post = NewsPost::factory()->create(['category_id' => $news->id]);
    $otherPost = NewsPost::factory()->create(['category_id' => $other->id]);
    $none = NewsPost::factory()->create();

    expect(NewsPost::query()->inCategory($news)->pluck('id')->all())->toBe([$post->id])
        ->and(NewsPost::query()->inCategory($other->slug)->pluck('id')->all())->toBe([$otherPost->id])
        ->and(NewsPost::query()->inCategory('unknown')->count())->toBe(0)
        ->and(NewsPost::query()->inCategory(null)->count())->toBe(3);

    Livewire::test(ListNewsPosts::class)
        ->assertCanSeeTableRecords([$post, $otherPost, $none])
        ->filterTable('category', $news->id)
        ->assertCanSeeTableRecords([$post])
        ->assertCanNotSeeTableRecords([$otherPost, $none]);
});

test('related posts are from the same category first, then the newest of the rest', function () {
    [$news, $other] = NewsCategory::factory()->count(2)->create();
    $make = fn (string $title, ?NewsCategory $category, int $days) => NewsPost::factory()
        ->create(['title' => $title, 'category_id' => $category?->id, 'published_at' => now()->addDays($days)]);
    $post = $make('This', $news, -3);
    $make('Same, old', $news, -30);
    $make('Same, newer', $news, -20);
    $make('Same, scheduled', $news, 5);
    $make('Other, newest', $other, -1);
    $make('Uncategorised', null, -2);

    expect($post->related()->pluck('title')->all())->toBe(['Same, newer', 'Same, old', 'Other, newest'])
        ->and($post->related(1)->pluck('title')->all())->toBe(['Same, newer'])
        ->and((new NewsPost)->related(2)->pluck('title')->all())->toBe(['Other, newest', 'Uncategorised']);
});

test('the contents list links to the main headings in blocks and text', function () {
    $post = new NewsPost(['content' => [
        text('<p>Hello</p><h2 id="old" style="text-align: center">Tea &amp; <em>cake</em></h2><h3>Small</h3><h2></h2>'),
        heading('Santa'),
        heading('Subheading', 'h3'),
        heading('Santa'),
        heading('Santa 2'),
        heading('★'),
    ]]);

    expect($post->inThisIssue())->toBe([
        ['id' => 'tea-cake', 'text' => 'Tea & cake'],
        ['id' => 'santa', 'text' => 'Santa'],
        ['id' => 'santa-2', 'text' => 'Santa'],
        ['id' => 'santa-2-2', 'text' => 'Santa 2'],
        ['id' => 'section', 'text' => '★'],
    ]);

    $html = Blade::render('<x-filament-cms::blocks :blocks="$post->contentBlocks()" />', ['post' => $post]);
    expect($html)->toContain('<h2 id="tea-cake" style="text-align: center">Tea &amp; <em>cake</em></h2><h3>Small</h3><h2></h2>');
    foreach ($post->headings() as $heading) {
        expect(substr_count($html, 'id="'.$heading['id'].'"'))->toBe(1);
    }
});

test('the contents list is left out when there are fewer than three headings', function () {
    $post = new NewsPost(['content' => [heading('One'), heading('Two')]]);

    expect($post->inThisIssue())->toBe([])
        ->and($post->inThisIssue(2))->toHaveCount(2)
        ->and($post->headings())->toHaveCount(2)
        ->and((new NewsPost)->headings())->toBe([]);
});

test('headings on pages are unchanged', function () {
    expect(view('filament-cms::blocks.heading', ['data' => ['text' => 'Visit', 'level' => 'h2']])->render())
        ->toStartWith('<h2 class="');
});

test('films can be played from the usual kinds of address', function (string $url, ?string $player) {
    expect(Film::from($url)?->embedUrl())->toBe($player);
})->with([
    ['https://www.youtube.com/watch?v=0ynZ_kgoIMA', 'https://www.youtube-nocookie.com/embed/0ynZ_kgoIMA'],
    ['https://m.youtube.com/watch?feature=share&v=0ynZ_kgoIMA&t=1m30s', 'https://www.youtube-nocookie.com/embed/0ynZ_kgoIMA?start=90'],
    ['https://youtu.be/0ynZ_kgoIMA?si=abc&t=45', 'https://www.youtube-nocookie.com/embed/0ynZ_kgoIMA?start=45'],
    ['https://youtube.com/shorts/0ynZ_kgoIMA', 'https://www.youtube-nocookie.com/embed/0ynZ_kgoIMA'],
    ['https://www.youtube.com/embed/0ynZ_kgoIMA', 'https://www.youtube-nocookie.com/embed/0ynZ_kgoIMA'],
    ['https://vimeo.com/76979871', 'https://player.vimeo.com/video/76979871?dnt=1'],
    ['https://vimeo.com/76979871/abc123def', 'https://player.vimeo.com/video/76979871?dnt=1&h=abc123def'],
    ['https://player.vimeo.com/video/76979871?h=abc123def', 'https://player.vimeo.com/video/76979871?dnt=1&h=abc123def'],
    ['https://www.youtube.com/@peakrailwayassociation9455', null],
    ['https://www.youtube.com/watch?v[]=0ynZ_kgoIMA', null],
    ['https://youtube.com.example.org/watch?v=0ynZ_kgoIMA', null],
    ['https://example.com/film.mp4', null],
]);

test('films that can not be played are linked to, and nothing is shown without one', function () {
    $render = fn (?string $url) => trim(Blade::render('<x-filament-cms::film :url="$url" :title="$title" />', ['url' => $url, 'title' => 'Steam & smoke']));

    expect($render('https://example.com/film'))->toContain('<a href="https://example.com/film"')->not->toContain('<iframe')
        ->and($render('https://youtu.be/0ynZ_kgoIMA'))->toContain('<iframe')->toContain('title="Film: Steam &amp; smoke"')
        ->and($render(null))->toBe('')
        ->and($render('javascript:alert(1)'))->toBe('');
});
