<?php

use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\EditNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\ListNewsPosts;
use AdamMarshall\FilamentCms\Models\NewsPost;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/**
 * A post published (or due to be) the given number of days from now.
 */
function newsPost(string $title, ?int $days): NewsPost
{
    return NewsPost::factory()->create(['title' => $title, 'published_at' => $days === null ? null : now()->addDays($days)]);
}

function lead(): ?string
{
    return NewsPost::leadStory()?->title;
}

test('the newest published post leads if none has been chosen', function () {
    expect(lead())->toBeNull();

    newsPost('Draft', null);
    newsPost('Scheduled', 1);
    expect(lead())->toBeNull();

    newsPost('Newest', -1);
    newsPost('Older', -5);
    expect(lead())->toBe('Newest');
});

test('the chosen story leads until another is chosen', function () {
    [$new, $old, $older] = [newsPost('New', -1), newsPost('Old', -5), newsPost('Older', -9)];
    $edited = $old->fresh()->updated_at;
    $this->travel(1)->hour();

    $old->chooseAsLead();
    newsPost('Brand new', 0);
    expect(lead())->toBe('Old')->and($old->fresh()->updated_at)->toEqual($edited);

    $older->chooseAsLead();
    expect(lead())->toBe('Older')
        ->and($older->isChosenAsLead())->toBeTrue()
        ->and($old->fresh()->isChosenAsLead())->toBeFalse();

    $older->stopLeading();
    expect(lead())->toBe('Brand new')->and($new->fresh()->isChosenAsLead())->toBeFalse();
});

test('a scheduled story takes over when it is published', function () {
    $current = newsPost('Current', -5);
    newsPost('Newest', -1);
    $scheduled = newsPost('Scheduled', 7);

    $current->chooseAsLead();
    $scheduled->chooseAsLead();
    expect(lead())->toBe('Current')->and($scheduled->isChosenAsLead())->toBeTrue();

    // Choosing another in the meantime doesn't cancel it.
    $this->travel(2)->days();
    $other = newsPost('Other', -1);
    $other->chooseAsLead();
    expect(lead())->toBe('Other');

    $this->travel(6)->days();
    expect(lead())->toBe('Scheduled')
        ->and($other->fresh()->isChosenAsLead())->toBeFalse();

    newsPost('Newer still', 0);
    expect(lead())->toBe('Scheduled');
    $scheduled->fresh()->stopLeading();
    expect(lead())->toBe('Newer still');
});

test('a chosen draft leads once it is published, and can be cancelled before then', function () {
    $current = newsPost('Current', -5);
    $draft = newsPost('Draft', null);
    $current->chooseAsLead();
    $this->travel(1)->hour();
    $draft->chooseAsLead();
    expect(lead())->toBe('Current');

    $draft->stopLeading();
    $draft->update(['published_at' => now()->subYear()]);
    expect(lead())->toBe('Current');

    $draft->update(['published_at' => null]);
    $draft->chooseAsLead();
    $draft->update(['published_at' => now()->subYear()]);
    expect(lead())->toBe('Draft');
});

test('the newest post leads when the lead is taken down, not the one before it', function (Closure $takeDown) {
    $past = newsPost('Past lead', -20);
    $lead = newsPost('Lead', 1);
    $past->chooseAsLead();
    $lead->chooseAsLead();
    $this->travel(2)->days();
    newsPost('Newest', 0);
    expect(lead())->toBe('Lead');

    $takeDown($lead->fresh());
    expect(lead())->toBe('Newest');
})->with([
    'deleted' => [fn (NewsPost $post) => $post->delete()],
    'made a draft' => [fn (NewsPost $post) => $post->update(['published_at' => null])],
    'rescheduled' => [fn (NewsPost $post) => $post->update(['published_at' => now()->addWeek()])],
]);

test('editors choose the lead story from the list', function () {
    signInWith('Manage Website News');
    $old = newsPost('Old', -5);
    newsPost('Newest', -1);
    $scheduled = newsPost('Scheduled', 3);

    $list = Livewire::test(ListNewsPosts::class)
        ->assertSee('“Newest” leads the news page because')
        ->assertActionHidden(TestAction::make('stopLeading')->table($old))
        ->callAction(TestAction::make('chooseAsLead')->table($old))
        ->assertNotified('Lead story chosen')
        ->assertSee('“Old” leads the news page.')
        ->assertActionHidden(TestAction::make('chooseAsLead')->table($old))
        ->callAction(TestAction::make('chooseAsLead')->table($scheduled))
        ->assertTableColumnStateSet('lead', 'Leading', $old)
        ->assertTableColumnStateSet('lead', 'Once published', $scheduled);
    expect(lead())->toBe('Old');

    $list->callAction(TestAction::make('stopLeading')->table($old))->assertNotified('No longer the lead story');
    expect(lead())->toBe('Newest');
});

test('the lead story can be chosen while editing a post, without saving other changes', function () {
    signInWith('Manage Website News');
    $post = newsPost('Post', -5);
    newsPost('Newest', -1);

    Livewire::test(EditNewsPost::class, ['record' => $post->id])
        ->fillForm(['title' => 'Unsaved'])
        ->callAction('chooseAsLead')
        ->assertFormSet(['title' => 'Unsaved'])
        ->assertActionHidden('chooseAsLead')
        ->assertActionVisible('stopLeading');

    expect(lead())->toBe('Post');
});

test('a copy of the lead story is not chosen too', function () {
    signInWith('Manage Website News');
    $post = newsPost('Post', -5);
    $post->chooseAsLead();

    $this->post(route('filament.admin.filament-cms.copy.news-post', $post))->assertRedirect();

    expect(NewsPost::query()->latest('id')->first())
        ->title->toBe('Post (copy)')
        ->lead_chosen_at->toBeNull();
});
