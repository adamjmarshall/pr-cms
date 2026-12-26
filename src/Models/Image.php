<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\ImageFactory;
use AdamMarshall\FilamentCms\Images\ImageSizes;
use AdamMarshall\FilamentCms\Images\ImageUsages;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * An image in the shared library. Smaller copies are made whenever its file changes, and
 * are removed along with it.
 */
class Image extends Model
{
    /** @use HasFactory<ImageFactory> */
    use HasFactory;

    protected $table = 'cms_images';

    protected $fillable = [
        'title',
        'category',
        'file',
        'alt',
        'decorative',
        'caption',
        'credit',
        'focal_point',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'sizes' => 'array',
            'decorative' => 'boolean',
            'focal_point' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $image): void {
            if ($image->isDirty('file')) {
                $image->forceFill(ImageSizes::make($image->file));
            }
        });

        static::updated(function (self $image): void {
            if ($image->isDirty('file')) {
                static::deleteFiles($image->getOriginal('file'), $image->getOriginal('sizes'));
            }
        });

        // The CMS explains why before it gets this far. This makes sure nothing else can leave
        // a gap on the website either: `delete()` returns false and the image is kept.
        static::deleting(fn (self $image): ?bool => ImageUsages::for($image)->isEmpty() ? null : false);

        static::deleted(fn (self $image) => static::deleteFiles($image->file, $image->sizes));
    }

    /**
     * The smallest copy that is at least the given width, or the largest there is. Without a
     * width, always the largest. The original is only used if copies couldn't be made.
     */
    public function url(?int $width = null): string
    {
        return Storage::disk(config('filament-cms.disk'))->url($this->path($width));
    }

    public function path(?int $width = null): string
    {
        $sizes = collect($this->sizes)->sortBy('width');
        $size = $width === null ? null : $sizes->first(fn (array $size): bool => $size['width'] >= $width);

        return ($size ?? $sizes->last())['file'] ?? $this->file;
    }

    /**
     * The value for the `srcset` attribute, or null if there are no copies to choose from.
     */
    public function srcset(): ?string
    {
        $disk = Storage::disk(config('filament-cms.disk'));

        return collect($this->sizes)
            ->sortBy('width')
            ->map(fn (array $size): string => $disk->url($size['file']).' '.$size['width'].'w')
            ->implode(', ') ?: null;
    }

    /**
     * The value for the CSS `object-position` property, which keeps the focal point in view
     * when the image is cropped.
     */
    public function objectPosition(): string
    {
        return (float) ($this->focal_point['x'] ?? 50).'% '.(float) ($this->focal_point['y'] ?? 50).'%';
    }

    /**
     * @param  ?array<array{width: int, file: string}>  $sizes
     */
    protected static function deleteFiles(string $file, ?array $sizes): void
    {
        Storage::disk(config('filament-cms.disk'))->delete([$file, ...array_column($sizes ?? [], 'file')]);
    }

    protected static function newFactory(): ImageFactory
    {
        return ImageFactory::new();
    }
}
