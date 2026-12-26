<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Documents;

use AdamMarshall\FilamentCms\Filament\Resources\Documents\Pages\CreateDocument;
use AdamMarshall\FilamentCms\Filament\Resources\Documents\Pages\EditDocument;
use AdamMarshall\FilamentCms\Filament\Resources\Documents\Pages\ListDocuments;
use AdamMarshall\FilamentCms\Filament\Resources\Documents\Schemas\DocumentForm;
use AdamMarshall\FilamentCms\Filament\Resources\Documents\Tables\DocumentsTable;
use AdamMarshall\FilamentCms\Models\Document;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Library';

    public static function form(Schema $schema): Schema
    {
        return DocumentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DocumentsTable::configure($table);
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
            'index' => ListDocuments::route('/'),
            'create' => CreateDocument::route('/create'),
            'edit' => EditDocument::route('/{record}/edit'),
        ];
    }
}
