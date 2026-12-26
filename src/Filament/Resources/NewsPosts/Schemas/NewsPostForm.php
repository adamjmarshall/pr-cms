<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Schemas;

use AdamMarshall\FilamentCms\Filament\Forms\ImagePicker;
use AdamMarshall\FilamentCms\Filament\Resources\NewsCategories\NewsCategoryResource;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Schemas\PageForm;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\NewsPost;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class NewsPostForm
{
    public static function configure(Schema $schema): Schema
    {
        $isRich = FilamentCmsPlugin::get()->hasRichNews();

        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? ''))),
                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                ...($isRich ? self::detailFields() : []),
                Textarea::make('excerpt')
                    ->rows(3)
                    ->columnSpanFull(),
                ...($isRich ? self::richFields() : self::plainFields()),
                DateTimePicker::make('published_at')
                    ->default(now())
                    ->helperText('Leave empty to keep as a draft. A future date schedules the post.'),
            ]);
    }

    /**
     * @return array<Component>
     */
    private static function plainFields(): array
    {
        return [
            RichEditor::make('body')
                ->fileAttachmentsDisk(config('filament-cms.disk'))
                ->fileAttachmentsDirectory('news/attachments')
                ->fileAttachmentsVisibility('public')
                ->columnSpanFull(),
            self::imageUpload(),
        ];
    }

    private static function imageUpload(): FileUpload
    {
        return FileUpload::make('image')
            ->image()
            ->disk(config('filament-cms.disk'))
            ->visibility('public')
            ->directory('news');
    }

    /**
     * @return array<Component>
     */
    private static function detailFields(): array
    {
        return [
            Select::make('category_id')
                ->label('Category')
                ->relationship('category', 'name', fn (Builder $query) => $query->ordered())
                ->createOptionForm(NewsCategoryResource::fields())
                ->preload()
                ->searchable()
                ->required(),
            TextInput::make('author')
                ->placeholder('Matt, Station Master at Rowsley South')
                ->helperText('Shown after "by". Leave empty to show no author.')
                ->datalist(fn (): array => NewsPost::query()->whereNotNull('author')->distinct()->orderBy('author')->pluck('author')->all())
                ->maxLength(255),
        ];
    }

    /**
     * @return array<Component>
     */
    private static function richFields(): array
    {
        $hasLibrary = FilamentCmsPlugin::get()->hasImageLibrary();

        return [
            ...($hasLibrary ? [
                ImagePicker::make('lead_photo')
                    ->label('Lead photo')
                    ->columnSpanFull(),
            ] : []),
            self::imageUpload()
                // Posts from before the library keep their photo until an editor removes it.
                ->visible(fn (?NewsPost $record): bool => ! $hasLibrary || filled($record?->image))
                ->helperText($hasLibrary ? 'From before lead photos were added. It\'s only used if there\'s no lead photo.' : null),
            PageForm::contentBuilder()
                ->exceptBlocks(['hero']) // The post's title is its main heading.
                ->label('Story'),
            TextInput::make('film_url')
                ->label('Film link')
                ->placeholder('https://www.youtube.com/watch?v=')
                ->helperText('YouTube and Vimeo films can play on the page. Others are shown as a link.')
                ->url()
                ->rule('url:http,https')
                ->maxLength(2048),
            TextInput::make('link_url')
                ->label('Link to another website instead')
                ->placeholder('https://')
                ->helperText('For a story that\'s on another website. Its headline goes straight there, and anything written above isn\'t shown.')
                ->url()
                ->rule('url:http,https')
                ->maxLength(2048),
        ];
    }
}
