<?php

namespace AdamMarshall\FilamentCms\Filament\Blocks;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

/**
 * Fields that several blocks share. Websites can use them in their own blocks too.
 */
class BlockFields
{
    /** Web addresses, pages on this website, places on a page, emails and phone numbers. */
    protected const LINK = '~^(https?://\S+|/(?!/)\S*|#\S+|\?\S+|mailto:\S+|tel:[+\d() -]+)$~i';

    public static function heading(): TextInput
    {
        return TextInput::make('heading')
            ->maxLength(255);
    }

    public static function intro(): Textarea
    {
        return Textarea::make('intro')
            ->label('Introduction')
            ->rows(2)
            ->maxLength(1000);
    }

    /**
     * Text with only the formatting that suits a designed section.
     */
    public static function text(string $name = 'text'): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']]);
    }

    public static function url(string $name = 'url'): TextInput
    {
        return TextInput::make($name)
            ->label('Link')
            ->helperText('A web address, a page on this website such as /tea-rooms, or a place on this page such as #questions.')
            ->maxLength(2000)
            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                if (filled($value) && ! preg_match(self::LINK, $value)) {
                    $fail('Start the link with https://, / or #.');
                }
            });
    }

    /**
     * Buttons or links. The first stands out most.
     */
    public static function links(int $max = 3, string $label = 'Buttons'): Repeater
    {
        return Repeater::make('links')
            ->label($label)
            ->schema([
                TextInput::make('label')
                    ->label('Words')
                    ->required()
                    ->maxLength(100),
                self::url()->required(),
            ])
            ->columns(2)
            ->defaultItems(0)
            ->maxItems($max)
            ->addActionLabel('Add')
            ->columnSpanFull();
    }

    /**
     * Pairs such as "Group size" and "20 or more".
     */
    public static function facts(): Repeater
    {
        return Repeater::make('facts')
            ->schema([
                TextInput::make('label')
                    ->placeholder('Group size')
                    ->required()
                    ->maxLength(100),
                TextInput::make('value')
                    ->placeholder('20 or more')
                    ->required()
                    ->maxLength(255),
            ])
            ->columns(2)
            ->defaultItems(0)
            ->addActionLabel('Add a fact')
            ->columnSpanFull();
    }

    public static function background(string $default = 'white', string $label = 'Background'): Select
    {
        $options = FilamentCmsPlugin::get()->getSectionBackgrounds();

        return Select::make('background')
            ->label($label)
            ->options($options)
            ->default(isset($options[$default]) ? $default : array_key_first($options))
            ->selectablePlaceholder(false)
            ->required();
    }

    public static function anchor(): TextInput
    {
        return TextInput::make('anchor')
            ->label('Name for links')
            ->prefix('#')
            ->helperText('Optional. If this is "schools", a link to #schools jumps here.')
            ->regex('/^[a-z][a-z0-9-]*$/')
            ->validationMessages(['regex' => 'Use lower case letters, numbers and hyphens, starting with a letter.'])
            ->maxLength(50);
    }

    /**
     * The settings at the end of each block.
     */
    public static function settings(string $background = 'white'): Grid
    {
        return Grid::make(2)
            ->schema([self::background($background), self::anchor()])
            ->columnSpanFull();
    }
}
