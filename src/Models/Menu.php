<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Support\Address;
use AdamMarshall\FilamentCms\Support\MenuItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

class Menu extends Model
{
    protected $table = 'cms_menus';

    protected $fillable = [
        'location',
        'items',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
        ];
    }

    /**
     * The menu for one of the website's locations, without anything visitors can't open.
     *
     * @return Collection<int, MenuItem>
     */
    public static function items(string $location): Collection
    {
        $plugin = FilamentCmsPlugin::find();

        if (! array_key_exists($location, $plugin?->getMenuLocations() ?? [])) {
            throw new InvalidArgumentException("The website has no menu location called [{$location}].");
        }

        $items = collect(static::query()->where('location', $location)->first()?->items);

        $pageIds = $items
            ->concat($items->flatMap(fn (array $item): array => $item['children'] ?? []))
            ->where('type', 'page')
            ->pluck('page_id')
            ->filter();

        $pages = $pageIds->isEmpty()
            ? collect()
            : Page::query()->published()->with('parent')->findMany($pageIds)->keyBy('id');

        return static::build($items, $pages, $plugin);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @param  Collection<int, Page>  $pages
     * @return Collection<int, MenuItem>
     */
    protected static function build(Collection $items, Collection $pages, FilamentCmsPlugin $plugin): Collection
    {
        return $items->map(function (array $item) use ($pages, $plugin): ?MenuItem {
            $page = $item['type'] === 'page' ? $pages->get($item['page_id'] ?? null) : null;

            $url = match ($item['type']) {
                'page' => $page ? $plugin->pageUrl($page) : null,
                'route' => static::routeUrl($item['route'] ?? '', $plugin),
                'url' => Address::isLink($item['url'] ?? null) ? $item['url'] : null,
                default => null,
            };

            // Takes everything beneath it too, so a group is never left without its page.
            if ($url === null && $item['type'] !== 'heading') {
                return null;
            }

            $children = static::build(collect($item['children'] ?? []), $pages, $plugin);

            if ($item['type'] === 'heading' && $children->isEmpty()) {
                return null;
            }

            return new MenuItem(($item['label'] ?? null) ?: ($page?->title ?? ''), $url, $children);
        })->filter()->values();
    }

    /**
     * Null if the website no longer offers the route, so changing its code can't break its menus.
     */
    protected static function routeUrl(string $name, FilamentCmsPlugin $plugin): ?string
    {
        if (! array_key_exists($name, $plugin->getMenuRoutes()) || ! Route::has($name)) {
            return null;
        }

        try {
            return route($name);
        } catch (UrlGenerationException) {
            return null;
        }
    }
}
