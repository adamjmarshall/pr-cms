<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Images;

use AdamMarshall\FilamentCms\Filament\Resources\Images\Pages\CreateImage;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Pages\EditImage;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Pages\ListImages;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Schemas\ImageForm;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Tables\ImagesTable;
use AdamMarshall\FilamentCms\Models\Image;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ImageResource extends Resource
{
    protected static ?string $model = Image::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Library';

    public static function form(Schema $schema): Schema
    {
        return ImageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ImagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListImages::route('/'),
            'create' => CreateImage::route('/create'),
            'edit' => EditImage::route('/{record}/edit'),
        ];
    }
}
