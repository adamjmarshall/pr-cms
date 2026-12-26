<?php

namespace AdamMarshall\FilamentCms\Images;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Finds where library images are used by looking through the saved content itself, so there is
 * no separate record to fall out of step when content is copied, imported or edited in code.
 */
class ImageUsages
{
    /** What the image picker calls the image's ID, wherever its value is stored. */
    public const KEY = 'library_image';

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
            ->flatMap(fn ($panel): array => $panel->getPlugin($id)->getImageLibraryModels())
            ->prepend(NewsPost::class)
            ->prepend(Page::class)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, ImageUsage>
     */
    public static function for(Model $image): Collection
    {
        $usages = collect();

        static::each(function (Model $record, array $ids) use ($image, $usages): void {
            if (in_array($image->getKey(), $ids)) {
                $usages->push(new ImageUsage($record));
            }
        });

        return $usages;
    }

    /**
     * How many places each image is used, by its ID. Unused images are left out.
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
            if (! is_string($value) || ! str_contains($value, '"'.self::KEY.'"')) {
                continue;
            }

            $value = json_decode($value, true);

            if (is_array($value)) {
                array_walk_recursive($value, function (mixed $value, string|int $key) use (&$ids): void {
                    if ($key === self::KEY && is_numeric($value)) {
                        $ids[] = (int) $value;
                    }
                });
            }
        }

        return array_values(array_unique($ids));
    }
}
