<?php

namespace AdamMarshall\FilamentCms\Tests;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('web')
            ->plugin(FilamentCmsPlugin::make());
    }
}
