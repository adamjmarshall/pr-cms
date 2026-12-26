<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\NewsPosts;

use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\EditNewsPost;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages\ListNewsPosts;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Schemas\NewsPostForm;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Tables\NewsPostsTable;
use AdamMarshall\FilamentCms\Models\NewsPost;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class NewsPostResource extends Resource
{
    protected static ?string $model = NewsPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    public static function form(Schema $schema): Schema
    {
        return NewsPostForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NewsPostsTable::configure($table);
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
            'index' => ListNewsPosts::route('/'),
            'create' => CreateNewsPost::route('/create'),
            'edit' => EditNewsPost::route('/{record}/edit'),
        ];
    }
}
