<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Schemas;

use AdamMarshall\FilamentCms\Content\ReusableTextUsages;
use AdamMarshall\FilamentCms\Models\ReusableText;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ReusableTextForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->helperText('Shown as the heading, or as the question in a Questions block.')
                    ->required()
                    ->maxLength(255),
                TextInput::make('note')
                    ->label('Note for editors')
                    ->helperText('Never shown on the website. Helps to tell apart texts with the same title, such as "Santa Specials".')
                    ->maxLength(255),
                RichEditor::make('body')
                    ->label('Text')
                    ->toolbarButtons([['bold', 'italic', 'link'], ['h3', 'bulletList', 'orderedList'], ['undo', 'redo']])
                    ->required()
                    ->columnSpanFull(),
                Section::make('Where it\'s used')
                    ->description('Changes show in all these places as soon as you save.')
                    ->schema([
                        View::make('filament-cms::images.usages')
                            ->viewData(fn (ReusableText $record): array => ['usages' => ReusableTextUsages::for($record)]),
                    ])
                    ->visibleOn('edit')
                    ->columnSpanFull(),
            ]);
    }
}
