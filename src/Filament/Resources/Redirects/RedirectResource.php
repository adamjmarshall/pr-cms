<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Redirects;

use AdamMarshall\FilamentCms\Filament\Resources\Redirects\Pages\CreateRedirect;
use AdamMarshall\FilamentCms\Filament\Resources\Redirects\Pages\EditRedirect;
use AdamMarshall\FilamentCms\Filament\Resources\Redirects\Pages\ListRedirects;
use AdamMarshall\FilamentCms\Filament\Resources\Redirects\Schemas\RedirectForm;
use AdamMarshall\FilamentCms\Filament\Resources\Redirects\Tables\RedirectsTable;
use AdamMarshall\FilamentCms\Models\Redirect;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return RedirectForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RedirectsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }
}
