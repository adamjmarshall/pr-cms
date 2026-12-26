<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Enquiries;

use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\Pages\ListEnquiries;
use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\Schemas\EnquiryInfolist;
use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\Tables\EnquiriesTable;
use AdamMarshall\FilamentCms\Models\Enquiry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EnquiryResource extends Resource
{
    protected static ?string $model = Enquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = 'Enquiries';

    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return EnquiryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EnquiriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnquiries::route('/'),
            'view' => ViewEnquiry::route('/{record}'),
        ];
    }
}
