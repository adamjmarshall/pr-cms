<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Notices;

use AdamMarshall\FilamentCms\Filament\Resources\Notices\Pages\CreateNotice;
use AdamMarshall\FilamentCms\Filament\Resources\Notices\Pages\EditNotice;
use AdamMarshall\FilamentCms\Filament\Resources\Notices\Pages\ListNotices;
use AdamMarshall\FilamentCms\Filament\Resources\Notices\Schemas\NoticeForm;
use AdamMarshall\FilamentCms\Filament\Resources\Notices\Tables\NoticesTable;
use AdamMarshall\FilamentCms\Models\Notice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class NoticeResource extends Resource
{
    protected static ?string $model = Notice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return NoticeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NoticesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotices::route('/'),
            'create' => CreateNotice::route('/create'),
            'edit' => EditNotice::route('/{record}/edit'),
        ];
    }
}
