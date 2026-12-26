<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Links;

use AdamMarshall\FilamentCms\Filament\Resources\Links\Pages\CreateLink;
use AdamMarshall\FilamentCms\Filament\Resources\Links\Pages\EditLink;
use AdamMarshall\FilamentCms\Filament\Resources\Links\Pages\ListLinks;
use AdamMarshall\FilamentCms\Filament\Resources\Links\Schemas\LinkForm;
use AdamMarshall\FilamentCms\Filament\Resources\Links\Tables\LinksTable;
use AdamMarshall\FilamentCms\Models\Link;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class LinkResource extends Resource
{
    protected static ?string $model = Link::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|UnitEnum|null $navigationGroup = 'Library';

    public static function form(Schema $schema): Schema
    {
        return LinkForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LinksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLinks::route('/'),
            'create' => CreateLink::route('/create'),
            'edit' => EditLink::route('/{record}/edit'),
        ];
    }
}
