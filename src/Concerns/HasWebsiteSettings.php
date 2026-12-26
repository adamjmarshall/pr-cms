<?php

namespace AdamMarshall\FilamentCms\Concerns;

use AdamMarshall\FilamentCms\Filament\Pages\ManageMenus;
use AdamMarshall\FilamentCms\Filament\Pages\ManageSiteDetails;
use AdamMarshall\FilamentCms\Filament\Resources\Notices\NoticeResource;
use AdamMarshall\FilamentCms\Filament\Resources\Redirects\RedirectResource;
use AdamMarshall\FilamentCms\Models\Page;
use Closure;
use Filament\Facades\Filament;
use Filament\Panel;

/**
 * The parts of the plugin that websites turn on: menus, site details, notices and redirects.
 */
trait HasWebsiteSettings
{
    /** @var array<string, string> */
    protected array $menuLocations = [];

    /** @var array<string, string> */
    protected array $menuRoutes = [];

    protected bool $hasSiteDetails = false;

    protected bool $hasNotices = false;

    protected bool $hasRedirects = false;

    protected ?Closure $pageUrlsUsing = null;

    /**
     * The plugin as the website set it up, or null if no panel has it. Unlike `get()`, this
     * works on the public website, where no panel is current.
     */
    public static function find(): ?static
    {
        $id = app(static::class)->getId();

        return collect(Filament::getPanels())
            ->first(fn (Panel $panel): bool => $panel->hasPlugin($id))
            ?->getPlugin($id);
    }

    /**
     * Turns on menus that editors arrange.
     *
     * @param  array<string, string>  $locations  The places the website has a menu, as key => name shown to editors.
     * @param  array<string, string>  $routes  The website's own pages that items can link to, as route name => name shown to editors.
     */
    public function menus(array $locations, array $routes = []): static
    {
        $this->menuLocations = $locations;
        $this->menuRoutes = $routes;

        return $this;
    }

    public function siteDetails(bool $condition = true): static
    {
        $this->hasSiteDetails = $condition;

        return $this;
    }

    public function notices(bool $condition = true): static
    {
        $this->hasNotices = $condition;

        return $this;
    }

    /**
     * Turns on redirects. The website must also add the HandleRedirects middleware.
     */
    public function redirects(bool $condition = true): static
    {
        $this->hasRedirects = $condition;

        return $this;
    }

    /**
     * Tells the CMS where the website shows each page. Menus need it to link to pages, and
     * redirects need it to keep a page's old address working.
     *
     * @param  Closure(Page): string  $callback
     */
    public function pageUrlsUsing(?Closure $callback): static
    {
        $this->pageUrlsUsing = $callback;

        return $this;
    }

    /**
     * @return array<string, string>
     */
    public function getMenuLocations(): array
    {
        return $this->menuLocations;
    }

    /**
     * @return array<string, string>
     */
    public function getMenuRoutes(): array
    {
        return $this->menuRoutes;
    }

    public function hasRedirects(): bool
    {
        return $this->hasRedirects;
    }

    public function hasPageUrls(): bool
    {
        return $this->pageUrlsUsing !== null;
    }

    public function pageUrl(Page $page): ?string
    {
        return $this->pageUrlsUsing ? ($this->pageUrlsUsing)($page) : null;
    }

    protected function registerWebsiteSettings(Panel $panel): void
    {
        $panel->pages([
            ...($this->menuLocations ? [ManageMenus::class] : []),
            ...($this->hasSiteDetails ? [ManageSiteDetails::class] : []),
        ]);

        $panel->resources([
            ...($this->hasNotices ? [NoticeResource::class] : []),
            ...($this->hasRedirects ? [RedirectResource::class] : []),
        ]);
    }
}
