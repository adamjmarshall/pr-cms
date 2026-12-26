<?php

namespace AdamMarshall\FilamentCms\Tests;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Routing\Middleware\SubstituteBindings;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('web')
            ->middleware([SubstituteBindings::class])
            ->plugin(FilamentCmsPlugin::make()
                ->previewPagesUsing(fn (Page $page) => view('test::page', ['page' => $page->load('children')]))
                ->previewNewsPostsUsing(fn (NewsPost $post) => view('test::news-post', ['post' => $post])));
    }
}
