<?php

namespace AdamMarshall\FilamentCms\Http\Controllers;

use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\NewsPostResource;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Copies a page or news post to a new draft and opens it for editing.
 */
class CopyController
{
    public function page(Page $page): RedirectResponse
    {
        return redirect(PageResource::getUrl('edit', ['record' => $this->copy($page)]));
    }

    public function newsPost(NewsPost $post): RedirectResponse
    {
        return redirect(NewsPostResource::getUrl('edit', ['record' => $this->copy($post)]));
    }

    private function copy(Page|NewsPost $record): Page|NewsPost
    {
        Gate::authorize('view', $record);
        Gate::authorize('create', $record::class);

        $copy = $record->replicate(['lead_chosen_at']);
        $copy->title = Str::substr($record->title, 0, 240).' (copy)';
        $copy->slug = $this->uniqueSlug($record);
        $copy->published_at = null;
        $copy->save();

        Notification::make()
            ->success()
            ->title('Copied to a new draft')
            ->body('Visitors won\'t see it until you set a published date.')
            ->send();

        return $copy;
    }

    private function uniqueSlug(Page|NewsPost $record): string
    {
        $base = Str::substr($record->slug, 0, 240).'-copy';
        $slug = $base;

        for ($number = 2; $record->newQuery()->where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
