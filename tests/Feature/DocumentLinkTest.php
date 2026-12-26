<?php

use AdamMarshall\FilamentCms\Filament\Resources\Documents\Pages\CreateDocument;
use AdamMarshall\FilamentCms\Filament\Resources\Documents\Pages\EditDocument;
use AdamMarshall\FilamentCms\Filament\Resources\Documents\Pages\ListDocuments;
use AdamMarshall\FilamentCms\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Route::get('documents/{slug}', fn (string $slug) => Document::query()->where('slug', $slug)->firstOrFail()->response())
        ->name('documents.show');
    Route::getRoutes()->refreshNameLookups();

    config(['filament-cms.document_route' => 'documents.show']);
});

test('the link stays the same when a document is renamed and its file replaced', function () {
    signInWith('Manage Website Documents');
    Storage::disk('cms')->put('documents/old.pdf', 'old version');
    $document = Document::factory()->create(['title' => 'Safety Policy', 'file' => 'documents/old.pdf']);
    $url = $document->url();

    expect($url)->toEndWith('/documents/safety-policy')
        ->and($this->get($url)->assertOk()->streamedContent())->toBe('old version');

    Livewire::test(EditDocument::class, ['record' => $document->getKey()])
        ->assertFormSet(['link' => $url])
        ->fillForm([
            'title' => 'Health and Safety Policy',
            'file' => [UploadedFile::fake()->createWithContent('new.pdf', '%PDF-1.4 new version')],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $document->refresh();
    $response = $this->get($url)->assertOk();

    expect($document->title)->toBe('Health and Safety Policy')
        ->and($document->file)->not->toBe('documents/old.pdf')
        ->and($document->url())->toBe($url)
        ->and($response->streamedContent())->toBe('%PDF-1.4 new version')
        ->and($response->headers->get('Content-Disposition'))->toBe('inline; filename=safety-policy.pdf')
        ->and($response->headers->get('Cache-Control'))->toContain('no-cache');
});

test('editors can choose the link when adding a document', function () {
    signInWith('Manage Website Documents');
    Document::factory()->create(['title' => 'Minutes']);
    $file = fn () => UploadedFile::fake()->create('policy.pdf', 10, 'application/pdf');

    Livewire::test(CreateDocument::class)
        ->fillForm(['title' => 'Minutes'])
        ->assertFormSet(['slug' => 'minutes-2'])
        ->fillForm(['slug' => 'Not valid!', 'file' => $file()])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'regex'])
        ->fillForm(['slug' => 'minutes'])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique'])
        ->fillForm(['slug' => 'agm-minutes'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Document::query()->latest('id')->first()->slug)->toBe('agm-minutes');
});

test('links are listed only once the website has a route for them', function () {
    signInWith('Manage Website Documents');
    $document = Document::factory()->create();

    Livewire::test(ListDocuments::class)->assertSee($document->url());

    config(['filament-cms.document_route' => null]);

    expect($document->url())->toBeNull();
    Livewire::test(ListDocuments::class)->assertOk()->assertTableColumnHidden('link');
    Livewire::test(CreateDocument::class)->assertOk();
    Livewire::test(EditDocument::class, ['record' => $document->getKey()])->assertOk()->assertFormFieldHidden('link');
});

test('a document whose file is missing is not found', function () {
    $this->get(Document::factory()->create()->url())->assertNotFound();
});

test('existing documents are given links', function () {
    $migration = require __DIR__.'/../../database/migrations/2026_12_26_193000_add_slug_to_cms_documents_table.php';
    $migration->down();

    foreach (['Minutes', 'Minutes', '???'] as $title) {
        DB::table('cms_documents')->insert(['title' => $title, 'file' => 'documents/a.pdf']);
    }

    $migration->up();

    expect(Document::query()->orderBy('id')->pluck('slug')->all())->toBe(['minutes', 'minutes-2', 'document']);
});
