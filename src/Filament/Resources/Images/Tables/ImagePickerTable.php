<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Images\Tables;

use AdamMarshall\FilamentCms\Models\Image;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The library as shown when choosing an image.
 */
class ImagePickerTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(Image::query())
            ->columns([
                Stack::make([
                    ImagesTable::thumbnail()->imageHeight(120),
                    ImagesTable::title(),
                    TextColumn::make('category')->color('gray'),
                ])->space(2),
            ])
            ->contentGrid(['sm' => 2, 'lg' => 3])
            ->filters([ImagesTable::categoryFilter()])
            ->defaultSort('id', 'desc')
            ->paginationPageOptions([12, 24, 48])
            ->defaultPaginationPageOption(12);
    }
}
