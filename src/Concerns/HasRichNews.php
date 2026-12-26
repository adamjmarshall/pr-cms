<?php

namespace AdamMarshall\FilamentCms\Concerns;

use AdamMarshall\FilamentCms\Filament\Resources\NewsCategories\NewsCategoryResource;
use Filament\Panel;

/**
 * Richer news posts, for websites that turn them on.
 */
trait HasRichNews
{
    protected bool $hasRichNews = false;

    /**
     * Turns on categories, authors, lead photos, films, page blocks and a lead story for news.
     * Lead photos also need the image library.
     */
    public function richNews(bool $condition = true): static
    {
        $this->hasRichNews = $condition;

        return $this;
    }

    public function hasRichNews(): bool
    {
        return $this->hasRichNews;
    }

    protected function registerRichNews(Panel $panel): void
    {
        $panel->resources($this->hasRichNews ? [NewsCategoryResource::class] : []);
    }
}
