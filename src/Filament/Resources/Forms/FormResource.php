<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Forms;

use AdamMarshall\FilamentCms\Filament\Resources\Forms\Pages\CreateForm;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\Pages\EditForm;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\Pages\ListForms;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\Schemas\FormForm;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\Tables\FormsTable;
use AdamMarshall\FilamentCms\Models\Form;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FormResource extends Resource
{
    protected static ?string $model = Form::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Enquiries';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return FormForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListForms::route('/'),
            'create' => CreateForm::route('/create'),
            'edit' => EditForm::route('/{record}/edit'),
        ];
    }
}
