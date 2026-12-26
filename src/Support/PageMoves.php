<?php

namespace AdamMarshall\FilamentCms\Support;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Models\Redirect;
use Illuminate\Support\Facades\DB;

/**
 * Adds redirects when a published page's address changes, if the website uses redirects.
 */
class PageMoves
{
    public function updated(Page $page): void
    {
        if (! $page->wasChanged(['slug', 'parent_id'])) {
            return;
        }

        $plugin = FilamentCmsPlugin::find();

        if (! $plugin?->hasRedirects() || ! $plugin->hasPageUrls()) {
            return;
        }

        $old = $page->newInstance([], true)->setRawAttributes($page->getRawOriginal(), true);
        $new = $page->newInstance([], true)->setRawAttributes($page->getAttributes(), true);

        DB::transaction(fn () => $this->compare($old, $new, $plugin));
    }

    /**
     * Includes the pages beneath, as the website may put the parent's slug in their addresses.
     *
     * @param  array<int, true>  $seen
     */
    protected function compare(Page $old, Page $new, FilamentCmsPlugin $plugin, array $seen = []): void
    {
        if (isset($seen[$new->getKey()])) {
            return;
        }

        $seen[$new->getKey()] = true;

        // Drafts have never had an address visitors could use.
        if ($old->published_at?->isPast()) {
            $oldUrl = $plugin->pageUrl($old);
            $newUrl = $plugin->pageUrl($new);

            if ($oldUrl !== null && $newUrl !== null) {
                Redirect::pageMoved($oldUrl, $newUrl);
            }
        }

        foreach ($new->children()->get() as $child) {
            $this->compare(
                (clone $child)->setRelation('parent', $old),
                (clone $child)->setRelation('parent', $new),
                $plugin,
                $seen,
            );
        }
    }
}
