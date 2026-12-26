<?php

namespace AdamMarshall\FilamentCms\Filament\Blocks;

use AdamMarshall\FilamentCms\Filament\Forms\ImagePicker;
use AdamMarshall\FilamentCms\Filament\Forms\ReusableTextSelect;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\ReusableText;
use BackedEnum;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * The blocks for building designed pages, which websites turn on. Each has a view of the same
 * name in resources/views/blocks.
 */
class SectionBlocks
{
    /** The colours are set in resources/views/components/section.blade.php. */
    public const BACKGROUNDS = [
        'white' => 'White',
        'light' => 'Light',
        'tinted' => 'Tinted',
        'accent' => 'Accent colour',
        'brand' => 'Brand colour',
    ];

    /**
     * @return array<Block>
     */
    public static function make(): array
    {
        return [
            self::hero(),
            self::keyFacts(),
            self::cards(),
            self::photoText(),
            self::priceList(),
            self::questions(),
            self::gallery(),
            self::steps(),
            self::buttonStrip(),
            self::contactBox(),
        ];
    }

    protected static function hero(): Block
    {
        return self::block('hero', 'Hero', Heroicon::OutlinedStar, [
            TextInput::make('heading')
                ->label('Main heading')
                ->helperText('Takes the place of the page\'s title at the top of the page.')
                ->required()
                ->maxLength(255),
            TextInput::make('subheading')
                ->maxLength(255),
            Textarea::make('text')
                ->rows(3)
                ->maxLength(1000)
                ->columnSpanFull(),
            ImagePicker::make('image')
                ->label('Photo')
                ->columnSpanFull(),
            BlockFields::links(),
            Select::make('layout')
                ->label('Photo position')
                ->options(['beside' => 'Beside the words', 'above' => 'Above the words', 'behind' => 'Partly behind the words'])
                ->default('beside')
                ->selectablePlaceholder(false)
                ->required(),
            BlockFields::background('brand'),
        ])->maxItems(1);
    }

    protected static function keyFacts(): Block
    {
        return self::block('key_facts', 'Key facts', Heroicon::OutlinedInformationCircle, [
            BlockFields::heading(),
            Select::make('style')
                ->options(['strip' => 'Strip across the page', 'numbers' => 'Large numbers or prices'])
                ->default('strip')
                ->selectablePlaceholder(false)
                ->required(),
            BlockFields::intro()->columnSpanFull(),
            Repeater::make('items')
                ->label('Facts')
                ->schema([
                    TextInput::make('label')
                        ->placeholder('Round trip')
                        ->maxLength(100),
                    TextInput::make('value')
                        ->placeholder('About 1½ hours')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('note')
                        ->label('Small print')
                        ->maxLength(255),
                    BlockFields::url(),
                ])
                ->columns(2)
                ->minItems(1)
                ->addActionLabel('Add a fact')
                ->columnSpanFull(),
            BlockFields::settings('accent'),
        ]);
    }

    protected static function cards(): Block
    {
        return self::block('cards', 'Cards', Heroicon::OutlinedSquares2x2, [
            BlockFields::heading(),
            Select::make('layout')
                ->label('Style')
                ->options([
                    'photo' => 'Photo above the words',
                    'beside' => 'Photo beside the words, in a box',
                    'box' => 'In a box, with or without a photo',
                    'line' => 'Words under a line, with no photo',
                ])
                ->default('photo')
                ->selectablePlaceholder(false)
                ->live()
                ->required(),
            BlockFields::intro()->columnSpanFull(),
            Repeater::make('items')
                ->label('Cards')
                ->schema([
                    ImagePicker::make('image')
                        ->label('Photo')
                        ->hidden(fn (Get $get): bool => $get('../../layout') === 'line')
                        ->columnSpanFull(),
                    TextInput::make('heading')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('price')
                        ->helperText('Optional. Shown beside the heading.')
                        ->maxLength(50),
                    Textarea::make('text')
                        ->rows(2)
                        ->maxLength(1000)
                        ->columnSpanFull(),
                    TextInput::make('highlight')
                        ->label('Bold line')
                        ->placeholder('£45 adults, £28 children')
                        ->maxLength(255)
                        ->columnSpanFull(),
                    BlockFields::facts(),
                    BlockFields::links(2, 'Links'),
                ])
                ->columns(2)
                ->minItems(1)
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => $state['heading'] ?? null)
                ->addActionLabel('Add a card')
                ->columnSpanFull(),
            Select::make('link_style')
                ->label('Show links as')
                ->options(['links' => 'Underlined words', 'buttons' => 'Buttons'])
                ->default('links')
                ->selectablePlaceholder(false)
                ->required(),
            TextInput::make('note')
                ->label('Small print under the cards')
                ->maxLength(255),
            BlockFields::settings(),
        ]);
    }

    protected static function photoText(): Block
    {
        return self::block('photo_text', 'Photo with text', Heroicon::OutlinedNewspaper, [
            BlockFields::heading()->required(),
            Select::make('side')
                ->label('Photo position')
                ->options(['left' => 'Left', 'right' => 'Right'])
                ->default('left')
                ->selectablePlaceholder(false)
                ->required(),
            ImagePicker::make('image')
                ->label('Photo')
                ->required()
                ->columnSpanFull(),
            BlockFields::text()->columnSpanFull(),
            BlockFields::facts(),
            BlockFields::links(),
            BlockFields::settings(),
        ]);
    }

    protected static function priceList(): Block
    {
        return self::block('price_list', 'Price list', Heroicon::OutlinedCurrencyPound, [
            BlockFields::heading(),
            Select::make('layout')
                ->label('Style')
                ->options(['list' => 'List', 'boxes' => 'Large prices in boxes'])
                ->default('list')
                ->selectablePlaceholder(false)
                ->required(),
            BlockFields::intro()->columnSpanFull(),
            ImagePicker::make('image')
                ->label('Photo')
                ->helperText('Optional. Shown beside the list.')
                ->columnSpanFull(),
            Repeater::make('items')
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('price')
                        ->placeholder('£14.50')
                        ->helperText('Leave empty for a list without prices, such as a menu.')
                        ->maxLength(50),
                    TextInput::make('description')
                        ->maxLength(500)
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->minItems(1)
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                ->addActionLabel('Add an item')
                ->columnSpanFull(),
            BlockFields::text()
                ->label('Text under the list')
                ->columnSpanFull(),
            BlockFields::links(),
            BlockFields::settings(),
        ]);
    }

    protected static function questions(): Block
    {
        $hasReusableText = FilamentCmsPlugin::get()->hasReusableText();
        $isWrittenHere = fn (Get $get): bool => blank($get('reusable_text'));

        return self::block('questions', 'Questions', Heroicon::OutlinedQuestionMarkCircle, [
            BlockFields::heading()->columnSpanFull(),
            BlockFields::intro()->columnSpanFull(),
            Repeater::make('items')
                ->label('Questions')
                ->schema([
                    ...($hasReusableText ? [
                        ReusableTextSelect::make()
                            ->placeholder('Write one here')
                            ->helperText('Choose one to use its title and text as the question and answer.')
                            ->live(),
                    ] : []),
                    TextInput::make('question')
                        ->visible($isWrittenHere)
                        ->required()
                        ->maxLength(255),
                    BlockFields::text('answer')
                        ->visible($isWrittenHere)
                        ->required(),
                ])
                ->minItems(1)
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => filled($state['reusable_text'] ?? null)
                    ? ReusableText::query()->find($state['reusable_text'])?->label()
                    : ($state['question'] ?? null))
                ->addActionLabel('Add a question')
                ->columnSpanFull(),
            BlockFields::links(2, 'Links under the questions'),
            BlockFields::settings(),
        ]);
    }

    protected static function gallery(): Block
    {
        return self::block('gallery', 'Gallery', Heroicon::OutlinedPhoto, [
            BlockFields::heading()->columnSpanFull(),
            BlockFields::intro()->columnSpanFull(),
            Repeater::make('images')
                ->label('Photos')
                ->helperText('One photo is shown whole. Two or more are cropped to the same shape.')
                ->schema([
                    ImagePicker::make('image')
                        ->hiddenLabel()
                        ->required(),
                ])
                ->minItems(1)
                ->grid(2)
                ->addActionLabel('Add a photo')
                ->columnSpanFull(),
            BlockFields::settings(),
        ]);
    }

    protected static function steps(): Block
    {
        return self::block('steps', 'Numbered steps', Heroicon::OutlinedListBullet, [
            BlockFields::heading()->columnSpanFull(),
            BlockFields::intro()->columnSpanFull(),
            ImagePicker::make('image')
                ->label('Photo')
                ->helperText('Optional. Shown beside the steps.')
                ->columnSpanFull(),
            Repeater::make('items')
                ->label('Steps')
                ->schema([
                    TextInput::make('heading')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('text')
                        ->maxLength(500),
                ])
                ->columns(2)
                ->minItems(1)
                ->addActionLabel('Add a step')
                ->columnSpanFull(),
            BlockFields::links(2, 'Links'),
            BlockFields::settings(),
        ]);
    }

    protected static function buttonStrip(): Block
    {
        return self::block('button_strip', 'Button strip', Heroicon::OutlinedMegaphone, [
            BlockFields::heading()
                ->required()
                ->columnSpanFull(),
            Textarea::make('text')
                ->rows(2)
                ->maxLength(1000)
                ->columnSpanFull(),
            BlockFields::links(2)->minItems(1)->defaultItems(1),
            BlockFields::settings('accent'),
        ]);
    }

    protected static function contactBox(): Block
    {
        return self::block('contact_box', 'Contact box', Heroicon::OutlinedPhone, [
            BlockFields::heading()
                ->default('Questions?')
                ->helperText('Put this straight after a Questions block to show it beside them on wide screens.')
                ->required()
                ->columnSpanFull(),
            Textarea::make('text')
                ->rows(2)
                ->maxLength(1000)
                ->columnSpanFull(),
            TextInput::make('phone')
                ->tel()
                ->maxLength(50),
            TextInput::make('email')
                ->email()
                ->maxLength(255),
            BlockFields::links(2),
            BlockFields::background('accent', 'Colour'),
            BlockFields::anchor(),
        ]);
    }

    /**
     * Shows each block's heading beside its name, to find it on a long page.
     *
     * @param  array<Component>  $schema
     */
    protected static function block(string $name, string $label, BackedEnum $icon, array $schema): Block
    {
        return Block::make($name)
            ->label(fn (?array $state = null): string => filled($state['heading'] ?? null) ? "{$label}: {$state['heading']}" : $label)
            ->icon($icon)
            ->schema($schema)
            ->columns(2);
    }
}
