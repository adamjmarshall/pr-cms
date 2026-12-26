<?php

use AdamMarshall\FilamentCms\Filament\Resources\Redirects\Pages\CreateRedirect;
use AdamMarshall\FilamentCms\Filament\Resources\Redirects\Pages\EditRedirect;
use AdamMarshall\FilamentCms\Filament\Resources\Redirects\Pages\ListRedirects;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Models\Redirect;
use AdamMarshall\FilamentCms\Support\RedirectImport;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

function redirects(): array
{
    return Redirect::query()->orderBy('from')->pluck('to', 'from')->all();
}

test('old addresses are redirected', function (string $address) {
    Redirect::create(['from' => 'https://old.example.org/About-Us/', 'to' => '/about']);

    $this->get($address)->assertStatus(301)->assertRedirect('/about')
        ->assertHeader('Cache-Control', 'max-age=3600, private');
})->with(['/about-us', '/About-Us/', '/about%2Dus']);

test('temporary redirects and other websites work', function () {
    Redirect::create(['from' => '/tickets', 'to' => 'https://tickets.example.org/a#b', 'permanent' => false]);

    $this->get('/tickets')->assertStatus(302)->assertRedirect('https://tickets.example.org/a#b');
    $this->get('/tickets?utm_source=x')->assertRedirect('https://tickets.example.org/a?utm_source=x#b');
    $this->post('/tickets')->assertStatus(405);
});

test('a page that exists is never redirected', function () {
    $page = Page::factory()->create(['slug' => 'visit', 'title' => 'Visit us']);
    Redirect::create(['from' => '/visit', 'to' => '/calendar']);
    Redirect::create(['from' => '/secret', 'to' => '/calendar']);

    $this->get('/visit')->assertOk()->assertSee('Visit us');
    $this->get('/secret')->assertOk();

    $page->update(['published_at' => null]);
    $this->get('/visit')->assertRedirect('/calendar');
});

test('addresses with no redirect are still not found', function () {
    $this->get('/nothing')->assertNotFound();
});

test('loops that get into the database are not followed', function () {
    Redirect::create(['from' => '/a', 'to' => '/b']);
    Redirect::create(['from' => '/b', 'to' => 'https://example.com/a']);

    $this->get('/a')->assertNotFound();
});

test('editors add and change redirects', function () {
    signInWith('Manage Website Settings');

    Livewire::test(CreateRedirect::class)
        ->fillForm(['from' => 'old/', 'to' => '/new', 'permanent' => 0])
        ->call('create')->assertHasNoFormErrors();

    $redirect = Redirect::sole();
    expect($redirect->from)->toBe('/old')->and($redirect->permanent)->toBeFalse();

    Livewire::test(EditRedirect::class, ['record' => $redirect->id])
        ->fillForm(['to' => '/newer'])
        ->call('save')->assertHasNoFormErrors();
    expect(redirects())->toBe(['/old' => '/newer'])->and($redirect->refresh()->permanent)->toBeFalse();
});

test('bad redirects are refused', function (string $from, string $to, string $field) {
    signInWith('Manage Website Settings');
    Redirect::create(['from' => '/b', 'to' => '/c']);
    Redirect::create(['from' => '/c', 'to' => 'https://example.com/A/?x=1']);

    Livewire::test(CreateRedirect::class)
        ->fillForm(['from' => $from, 'to' => $to])
        ->call('create')->assertHasFormErrors([$field]);
})->with([
    'itself' => ['/a', '/a/', 'from'],
    'a longer loop' => ['/a', '/b', 'from'],
    'already used' => ['/B/', '/d', 'from'],
    'home page' => ['/', '/d', 'from'],
    'query' => ['/?p=12', '/d', 'from'],
    'unsafe' => ['/x', 'javascript:alert(1)', 'to'],
]);

test('a list can be imported', function () {
    Redirect::create(['from' => '/kept', 'to' => '/somewhere']);
    Redirect::create(['from' => '/changed', 'to' => '/before']);

    $import = RedirectImport::run(implode("\r\n", [
        "\u{FEFF}Old address,New address,Type",
        'https://www.example.com/about-us/,/about',
        '"/with, comma",/comma,temporary',
        '',
        '/changed/,/after,301',
        '/?p=12,/post',
        '/about-us,/other',
        '/no-target',
        '/loop,/loop',
        '/odd,/type,sometimes',
    ]));

    expect(redirects())->toBe([
        '/about-us' => '/about', '/changed' => '/after', '/kept' => '/somewhere', '/with, comma' => '/comma',
    ])
        ->and(Redirect::findFor('/with, comma')->permanent)->toBeFalse()
        ->and($import->created)->toBe(2)->and($import->updated)->toBe(1)
        ->and(array_keys($import->skipped))->toBe([6, 7, 8, 9, 10]);
});

test('importing copes with rows that depend on each other', function () {
    Redirect::create(['from' => '/b', 'to' => '/a']);

    $import = RedirectImport::run("/a\t/b\n/b\t/c\n/x\t/y\n/y\t/x");

    expect($import->skipped)->toHaveCount(1)->toHaveKey(4)
        ->and(redirects())->toBe(['/a' => '/b', '/b' => '/c', '/x' => '/y']);
});

test('editors import a file or a pasted list', function () {
    signInWith('Manage Website Settings');

    Livewire::test(ListRedirects::class)
        ->callAction('import', ['list' => "/a,/b\n/<b>,nowhere"])
        ->assertHasNoActionErrors()->assertNotified('Import finished');
    Livewire::test(ListRedirects::class)
        ->callAction('import', ['file' => UploadedFile::fake()->createWithContent('list.csv', "from,to\n/c,/d")])
        ->assertHasNoActionErrors();
    Livewire::test(ListRedirects::class)->callAction('import', [])->assertHasActionErrors();

    expect(redirects())->toBe(['/a' => '/b', '/c' => '/d']);
});

test('changing the slug of a published page keeps its old address working', function () {
    Redirect::create(['from' => '/older', 'to' => 'https://example.com/first#map']);
    $page = Page::factory()->create(['slug' => 'first', 'title' => 'The page']);

    $page->update(['slug' => 'second']);
    expect(redirects())->toBe(['/first' => '/second', '/older' => '/second#map']);
    $this->get('/first')->assertRedirect('/second');

    $page->update(['slug' => 'first']);
    expect(redirects())->toBe(['/older' => '/first#map', '/second' => '/first']);
    $this->get('/first')->assertOk();
});

test('pages beneath one that moves are redirected too', function () {
    $parent = Page::factory()->create(['slug' => 'visit']);
    $child = Page::factory()->create(['slug' => 'tea', 'parent_id' => $parent->id]);
    Page::factory()->create(['slug' => 'draft', 'parent_id' => $parent->id, 'published_at' => null]);

    $parent->update(['slug' => 'plan']);
    expect(redirects())->toBe(['/visit' => '/plan', '/visit/tea' => '/plan/tea']);

    $child->update(['parent_id' => null]);
    expect(redirects())->toBe(['/plan/tea' => '/tea', '/visit' => '/plan', '/visit/tea' => '/tea']);
});

test('drafts and other changes add no redirect', function () {
    Page::factory()->create(['published_at' => null])->update(['slug' => 'moved']);
    Page::factory()->create()->update(['title' => 'Renamed']);

    expect(redirects())->toBe([]);
});

test('redirects need the settings permission', function () {
    signInWith('Manage Website Pages');
    Livewire::test(ListRedirects::class)->assertForbidden();
});
