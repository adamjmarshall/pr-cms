<?php

namespace AdamMarshall\FilamentCms\Tests;

use AdamMarshall\FilamentCms\Filament\Forms\ImagePicker;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;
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
            ->plugin(tap(FilamentCmsPlugin::make(), config('testing.plugin') ?? fn () => null)
                ->forms(config('testing.forms', false))
                ->sectionBlocks(config('testing.sections', false))
                ->reusableText(config('testing.sections', false))
                ->previewPagesUsing(fn (Page $page) => view('test::page', ['page' => $page->load('children')]))
                ->previewNewsPostsUsing(fn (NewsPost $post) => view('test::news-post', ['post' => $post]))
                ->imageLibrary(usedIn: [Event::class])
                ->pageBlocks(fn () => [
                    Block::make('photo')->schema([ImagePicker::make('photo')->required()]),
                    Block::make('opening_times')->schema([TextInput::make('season')->required()]),
                ]));
    }
}
