<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts;

use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Pages\CreateReusableText;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Pages\EditReusableText;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Pages\ListReusableTexts;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Schemas\ReusableTextForm;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Tables\ReusableTextsTable;
use AdamMarshall\FilamentCms\Models\ReusableText;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ReusableTextResource extends Resource
{
    protected static ?string $model = ReusableText::class;

    protected static ?string $slug = 'reusable-text';

    protected static ?string $modelLabel = 'reusable text';

    protected static ?string $pluralModelLabel = 'reusable text';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Library';

    public static function form(Schema $schema): Schema
    {
        return ReusableTextForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReusableTextsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReusableTexts::route('/'),
            'create' => CreateReusableText::route('/create'),
            'edit' => EditReusableText::route('/{record}/edit'),
        ];
    }
}
