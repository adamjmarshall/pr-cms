<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\NewsCategories;

use AdamMarshall\FilamentCms\Filament\Resources\NewsCategories\Pages\ManageNewsCategories;
use AdamMarshall\FilamentCms\Models\NewsCategory;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class NewsCategoryResource extends Resource
{
    protected static ?string $model = NewsCategory::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    public static function form(Schema $schema): Schema
    {
        return $schema->components(self::fields());
    }

    /**
     * Also used to add a category while writing a post.
     *
     * @return array<TextInput>
     */
    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->placeholder('Newsletters')
                ->required()
                ->unique(NewsCategory::class, ignoreRecord: true)
                ->maxLength(255),
            TextInput::make('singular_name')
                ->label('Name for a single post')
                ->placeholder('Newsletter')
                ->helperText('Leave empty if it\'s the same.')
                ->maxLength(255),
        ];
    }

    public static function table(Table $table): Table
    {
        $isUsed = fn (NewsCategory $record): bool => $record->posts()->exists();

        return $table
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('singular_name')
                    ->label('Name for a single post')
                    ->state(fn (NewsCategory $record): string => $record->label()),
                TextColumn::make('posts_count')
                    ->label('Posts')
                    ->counts('posts'),
            ])
            ->defaultSort(fn ($query) => $query->ordered())
            ->reorderable('sort_order')
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalHeading(fn (NewsCategory $record): string => $isUsed($record) ? 'This category is in use' : 'Delete category')
                    ->modalDescription(fn (NewsCategory $record): string => $isUsed($record)
                        ? 'Move its posts to another category first, then you can delete it.'
                        : 'Are you sure? This can\'t be undone.')
                    ->modalSubmitAction(fn (Action $action, NewsCategory $record): Action|false => $isUsed($record) ? false : $action)
                    ->failureNotificationTitle('This category is in use, so it can\'t be deleted'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageNewsCategories::route('/'),
        ];
    }
}
