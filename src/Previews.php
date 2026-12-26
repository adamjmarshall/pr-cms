<?php

namespace AdamMarshall\FilamentCms;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Holds unsaved content for a short time, so it can be shown on the website's own template
 * without touching the saved record. Only the editor who made a preview can open it.
 */
class Previews
{
    protected const MINUTES = 60;

    /**
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $attributes
     */
    public static function store(string $model, ?Model $record, array $attributes): string
    {
        $token = (string) Str::uuid();

        Cache::put(static::cacheKey($token), [
            'model' => $model,
            'id' => $record?->getKey(),
            'attributes' => $attributes,
        ], now()->addMinutes(static::MINUTES));

        return $token;
    }

    public static function find(string $token): ?Model
    {
        $preview = Cache::get(static::cacheKey($token));

        if ($preview === null) {
            return null;
        }

        $record = $preview['id'] === null ? new $preview['model'] : $preview['model']::query()->find($preview['id']);

        // The form's state also has the ID and dates, which apps in strict mode refuse to fill.
        return $record?->fill(Arr::only($preview['attributes'], $record->getFillable()));
    }

    protected static function cacheKey(string $token): string
    {
        return 'filament-cms.preview.'.Filament::auth()->id().'.'.$token;
    }
}
