<?php

namespace AdamMarshall\FilamentCms\Content;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Finds where something shared is used by looking through the saved content itself, so there is
 * no separate record to fall out of step when content is copied, imported or edited in code.
 */
abstract class ContentUsages
{
    /** The key its ID is stored under, wherever that is in the content. */
    public const KEY = '';

    /**
     * The website's own models to search, as listed on the plugin.
     *
     * @return array<class-string<Model>>
     */
    abstract protected static function websiteModels(FilamentCmsPlugin $plugin): array;

    /**
     * The models that are searched: pages, news posts and any the website has added.
     *
     * @return array<class-string<Model>>
     */
    public static function models(): array
    {
        $id = FilamentCmsPlugin::make()->getId();

        return collect(Filament::getPanels())
            ->filter(fn ($panel): bool => $panel->hasPlugin($id))
            ->flatMap(fn ($panel): array => static::websiteModels($panel->getPlugin($id)))
            ->prepend(NewsPost::class)
            ->prepend(Page::class)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  class-string<Model>  $model
     */
    public static function searches(string $model): bool
    {
        return collect(static::models())->contains(fn (string $searched): bool => is_a($model, $searched, true));
    }

    /**
     * @return Collection<int, ContentUsage>
     */
    public static function for(Model $shared): Collection
    {
        $usages = collect();

        static::each(function (Model $record, array $ids) use ($shared, $usages): void {
            if (in_array($shared->getKey(), $ids)) {
                $usages->push(new ContentUsage($record));
            }
        });

        return $usages;
    }

    /**
     * How many places each one is used, by its ID. Any that are unused are left out.
     *
     * @return array<int, int>
     */
    public static function counts(): array
    {
        $counts = [];

        static::each(function (Model $record, array $ids) use (&$counts): void {
            foreach ($ids as $id) {
                $counts[$id] = ($counts[$id] ?? 0) + 1;
            }
        });

        return $counts;
    }

    /**
     * @param  callable(Model, array<int>): void  $callback
     */
    protected static function each(callable $callback): void
    {
        foreach (static::models() as $model) {
            // Includes anything soft deleted, as it could be restored.
            foreach ($model::query()->withoutGlobalScopes()->cursor() as $record) {
                if ($ids = static::idsIn($record)) {
                    $callback($record, $ids);
                }
            }
        }
    }

    /**
     * @return array<int>
     */
    protected static function idsIn(Model $record): array
    {
        $ids = [];

        foreach ($record->getAttributes() as $value) {
            if (! is_string($value) || ! str_contains($value, '"'.static::KEY.'"')) {
                continue;
            }

            $value = json_decode($value, true);

            if (is_array($value)) {
                array_walk_recursive($value, function (mixed $value, string|int $key) use (&$ids): void {
                    if ($key === static::KEY && is_numeric($value)) {
                        $ids[] = (int) $value;
                    }
                });
            }
        }

        return array_values(array_unique($ids));
    }
}
