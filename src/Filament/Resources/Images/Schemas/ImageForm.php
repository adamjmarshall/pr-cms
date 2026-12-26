<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Images\Schemas;

use AdamMarshall\FilamentCms\Filament\Forms\FocalPointPicker;
use AdamMarshall\FilamentCms\Images\ImageSizes;
use AdamMarshall\FilamentCms\Images\ImageUsages;
use AdamMarshall\FilamentCms\Models\Image;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ImageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            ...self::components(),
            Section::make('Where it\'s used')
                ->schema([
                    View::make('filament-cms::images.usages')
                        ->viewData(fn (?Image $record): array => ['usages' => $record ? ImageUsages::for($record) : collect()]),
                ])
                ->visibleOn('edit')
                ->columnSpanFull(),
        ]);
    }

    /**
     * Also used to upload an image from the image picker.
     *
     * @return array<Component>
     */
    public static function components(): array
    {
        return [
            FileUpload::make('file')
                ->label('Image')
                ->disk(config('filament-cms.disk'))
                ->visibility('public')
                ->directory('images')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(10 * 1024)
                ->rule(fn (): Closure => self::notTooManyPixels(...))
                ->preventFilePathTampering()
                ->helperText(fn (string $operation): string => $operation === 'edit'
                    ? 'To replace it everywhere it\'s used, remove this file and upload the new one.'
                    : 'JPEG, PNG or WebP, up to 10 MB.')
                ->required()
                ->live()
                ->afterStateUpdated(function (Get $get, Set $set, mixed $state): void {
                    $file = Arr::first(Arr::wrap($state));

                    if (blank($get('title')) && $file instanceof TemporaryUploadedFile) {
                        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                        $set('title', Str::of($name)->replace(['-', '_'], ' ')->squish()->ucfirst()->limit(255, '')->toString());
                    }
                })
                ->columnSpanFull(),
            TextInput::make('title')
                ->helperText('Only shown here, to help find it.')
                ->required()
                ->maxLength(255),
            TextInput::make('category')
                ->datalist(fn (): array => Image::query()->whereNotNull('category')->distinct()->pluck('category')->all())
                ->maxLength(255),
            Toggle::make('decorative')
                ->label('Decorative only')
                ->helperText('For images that add nothing for someone who can\'t see them. Screen readers will skip it.')
                ->live()
                ->columnSpanFull(),
            TextInput::make('alt')
                ->label('Alt text')
                ->helperText('Describe what the image shows, for people who can\'t see it.')
                ->required()
                ->maxLength(255)
                ->hidden(fn (Get $get): bool => (bool) $get('decorative'))
                ->columnSpanFull(),
            TextInput::make('caption')
                ->maxLength(255),
            TextInput::make('credit')
                ->helperText('Shown as typed, such as "Photo: Jane Smith".')
                ->maxLength(255),
            FocalPointPicker::make('focal_point')
                ->label('Focal point')
                ->helperText('Click the most important part. It\'s kept in view when the image is cropped, as in the examples.')
                ->imageUrl(fn (Get $get): ?string => self::imageUrl($get('file')))
                ->columnSpanFull(),
        ];
    }

    private static function imageUrl(mixed $state): ?string
    {
        $file = Arr::first(Arr::wrap($state));

        return match (true) {
            $file instanceof TemporaryUploadedFile => $file->isPreviewable() ? $file->temporaryUrl() : null,
            filled($file) => Storage::disk(config('filament-cms.disk'))->url($file),
            default => null,
        };
    }

    private static function notTooManyPixels(string $attribute, mixed $value, Closure $fail): void
    {
        $size = $value instanceof TemporaryUploadedFile ? @getimagesizefromstring($value->get()) : null;

        if ($size === false) {
            $fail('This file can\'t be read as an image.');
        } elseif ($size && ImageSizes::MAX_MEGAPIXELS * 1_000_000 < $size[0] * $size[1]) {
            $fail('This image is too large. Make it smaller than '.ImageSizes::MAX_MEGAPIXELS.' megapixels first.');
        }
    }
}
