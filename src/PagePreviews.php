<?php

namespace AdamMarshall\FilamentCms;

use AdamMarshall\FilamentCms\Models\Page;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Holds unsaved page content for a short time, so it can be shown on the website's own
 * template without touching the saved page. Only the editor who made a preview can open it.
 */
class PagePreviews
{
    protected const MINUTES = 60;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function store(?Page $page, array $attributes): string
    {
        $token = (string) Str::uuid();

        Cache::put(static::cacheKey($token), [
            'id' => $page?->getKey(),
            'attributes' => $attributes,
        ], now()->addMinutes(static::MINUTES));

        return $token;
    }

    public static function find(string $token): ?Page
    {
        $preview = Cache::get(static::cacheKey($token));

        if ($preview === null) {
            return null;
        }

        $page = $preview['id'] === null ? new Page : Page::query()->find($preview['id']);

        return $page?->fill($preview['attributes']);
    }

    protected static function cacheKey(string $token): string
    {
        return 'filament-cms.page-preview.'.Filament::auth()->id().'.'.$token;
    }
}
