<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    protected $table = 'cms_documents';

    protected $fillable = [
        'title',
        'slug',
        'category',
        'file',
        'sort_order',
    ];

    protected static function booted(): void
    {
        // Only set on creation: links people have been sent must survive a change of title.
        static::creating(function (self $document): void {
            if (blank($document->slug)) {
                $document->slug = static::uniqueSlug($document->title);
            }
        });
    }

    public static function uniqueSlug(?string $title): string
    {
        $base = Str::substr(Str::slug($title ?? ''), 0, 240) ?: 'document';
        $slug = $base;

        for ($number = 2; static::query()->where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }

    /**
     * The website's permanent address for the document, whichever file it currently has.
     * Null if the website hasn't set the `document_route` config.
     */
    public function url(): ?string
    {
        $route = config('filament-cms.document_route');

        return $route ? route($route, ['slug' => $this->slug]) : null;
    }

    /**
     * Sends the current file from the website itself. Redirecting to the disk would put an
     * address that stops being current when the file is replaced in people's address bars.
     */
    public function response(): StreamedResponse
    {
        $disk = Storage::disk(config('filament-cms.disk'));

        abort_unless($disk->exists($this->file), 404);

        $extension = pathinfo($this->file, PATHINFO_EXTENSION);

        return $disk->response($this->file, $this->slug.($extension ? ".{$extension}" : ''), [
            'Cache-Control' => 'no-cache, private', // So a replaced file is seen straight away.
        ]);
    }

    protected static function newFactory(): DocumentFactory
    {
        return DocumentFactory::new();
    }
}
