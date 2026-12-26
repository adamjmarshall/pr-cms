<?php

use AdamMarshall\FilamentCms\Filament\Resources\NewsCategories\NewsCategoryResource;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\EditNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\ListNewsPosts;
use AdamMarshall\FilamentCms\Models\NewsPost;
use Filament\Facades\Filament;
use Livewire\Livewire;

test('websites that have not turned richer news on keep the same form and list', function () {
    signInWith('Manage Website News');
    $post = NewsPost::factory()->create();

    expect(Filament::getPanel('admin')->getResources())->not->toContain(NewsCategoryResource::class);

    foreach ([Livewire::test(CreateNewsPost::class), Livewire::test(EditNewsPost::class, ['record' => $post->id])] as $form) {
        expect(array_keys($form->instance()->form->getFlatFields(withHidden: true)))
            ->toBe(['title', 'slug', 'excerpt', 'body', 'image', 'published_at']);
    }

    $list = Livewire::test(ListNewsPosts::class)
        ->assertCanSeeTableRecords([$post])
        ->assertDontSee('lead story')
        ->assertDontSee('leads the news page');

    expect(array_keys($list->instance()->getTable()->getColumns()))->toBe(['title', 'published_at'])
        ->and(array_keys($list->instance()->getTable()->getFlatActions()))->toBe(['edit'])
        ->and($list->instance()->getTable()->getFilters())->toBe([]);
});

test('saving a post leaves the new fields alone', function () {
    signInWith('Manage Website News');
    $post = NewsPost::factory()->create();

    Livewire::test(EditNewsPost::class, ['record' => $post->id])
        ->assertActionHidden('chooseAsLead')
        ->assertActionHidden('stopLeading')
        ->fillForm(['body' => '<p>Edited</p>'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($post->fresh())
        ->body->toBe('<p>Edited</p>')
        ->content->toBeNull()
        ->category_id->toBeNull()
        ->lead_photo->toBeNull();
});
