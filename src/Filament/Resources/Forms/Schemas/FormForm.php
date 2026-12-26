<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Forms\Schemas;

use AdamMarshall\FilamentCms\Models\Form;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class FormForm
{
    public static function configure(Schema $schema): Schema
    {
        $defaults = new Form;

        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')
                    ->helperText('Used in the CMS, and read out to visitors using a screen reader.')
                    ->required()
                    ->maxLength(255),
                Section::make('Enquiry types')
                    ->description('Visitors choose one of these. If there’s only one, they aren’t asked.')
                    ->schema([
                        TextInput::make('types_label')
                            ->label('Question')
                            ->default($defaults->types_label)
                            ->required()
                            ->maxLength(255),
                        Repeater::make('types')
                            ->hiddenLabel()
                            ->schema([
                                static::key(),
                                TextInput::make('label')
                                    ->label('Name')
                                    ->required()
                                    ->distinct()
                                    ->maxLength(100)
                                    ->live(onBlur: true),
                                TextInput::make('email')
                                    ->label('Email enquiries to')
                                    ->helperText('Enquiries are saved but not emailed to anyone while this is empty.')
                                    ->email()
                                    ->maxLength(255),
                            ])
                            ->columns(2)
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->addActionLabel('Add enquiry type')
                            ->required()
                            ->minItems(1),
                    ]),
                Section::make('Questions')
                    ->schema([
                        Repeater::make('questions')
                            ->hiddenLabel()
                            ->schema(static::question())
                            ->columns(2)
                            ->default([
                                ['kind' => 'name', 'label' => 'Name'],
                                ['kind' => 'email', 'label' => 'Email'],
                            ])
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->collapsible()
                            ->addActionLabel('Add question')
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                foreach (Form::SENDER_KINDS as $kind) {
                                    if (collect($value)->where('kind', $kind)->count() !== 1) {
                                        $fail('Include one “'.Form::KINDS[$kind].'” question, so staff can reply.');
                                    }
                                }
                            }),
                    ]),
                Section::make('Sending')
                    ->schema([
                        RichEditor::make('note')
                            ->label('Note above the button')
                            ->helperText('Such as how their details will be used, with a link to the privacy policy.')
                            ->toolbarButtons([['bold', 'italic', 'link']]),
                        TextInput::make('button_label')
                            ->label('Button')
                            ->default($defaults->button_label)
                            ->required()
                            ->maxLength(100),
                        Textarea::make('confirmation')
                            ->label('Message once sent')
                            ->default($defaults->confirmation)
                            ->required()
                            ->maxLength(1000),
                        TextInput::make('keep_months')
                            ->label('Delete enquiries after')
                            ->helperText('Counted from the day each one arrives. Changing this affects enquiries already saved, and copies in email inboxes aren’t deleted.')
                            ->suffix('months')
                            ->default($defaults->keep_months)
                            ->required()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(120),
                    ]),
            ]);
    }

    /**
     * @return array<Component>
     */
    protected static function question(): array
    {
        $asksEveryone = fn (Get $get): bool => in_array($get('kind'), Form::SENDER_KINDS, true);

        return [
            static::key(),
            TextInput::make('label')
                ->label('Question')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true),
            Select::make('kind')
                ->label('Answer')
                ->options(Form::KINDS)
                ->required()
                ->live(),
            TagsInput::make('options')
                ->label('Choices')
                ->placeholder('Type a choice and press Enter')
                ->required()
                ->nestedRecursiveRules(['string', 'max:255'])
                ->visible(fn (Get $get): bool => $get('kind') === 'select')
                ->columnSpanFull(),
            TextInput::make('help')
                ->label('Hint')
                ->maxLength(255),
            Select::make('types')
                ->label('Ask for')
                ->placeholder('All enquiry types')
                ->multiple()
                ->options(fn (Get $get): array => collect($get('../../types'))
                    ->filter(fn (array $type): bool => filled($type['key'] ?? null) && filled($type['label'] ?? null))
                    ->pluck('label', 'key')
                    ->all())
                ->hidden($asksEveryone),
            Toggle::make('required')
                ->label('Must be answered')
                ->hidden($asksEveryone),
        ];
    }

    /**
     * Set when the item is added, so questions can refer to new enquiry types before they're saved.
     */
    protected static function key(): Hidden
    {
        return Hidden::make('key')
            ->default(fn (): string => Str::lower((string) Str::ulid()));
    }
}
