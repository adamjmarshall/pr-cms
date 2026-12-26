<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\NewsCategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class NewsCategory extends Model
{
    /** @use HasFactory<NewsCategoryFactory> */
    use HasFactory;

    protected $table = 'cms_news_categories';

    protected $fillable = [
        'name',
        'singular_name',
        'slug',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $category): void {
            // Only set on creation: links people have been sent must survive a change of name.
            if (blank($category->slug)) {
                $category->slug = static::uniqueSlug($category->name);
            }

            $category->sort_order ??= static::query()->max('sort_order') + 1;
        });

        // The CMS explains why before it gets this far. `delete()` returns false.
        static::deleting(fn (self $category): ?bool => $category->posts()->exists() ? false : null);
    }

    protected static function uniqueSlug(?string $name): string
    {
        $base = Str::substr(Str::slug($name ?? ''), 0, 240) ?: 'category';
        $slug = $base;

        for ($number = 2; static::query()->where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }

    /**
     * In the order editors have put them.
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(NewsPost::class, 'category_id');
    }

    /**
     * What to call a single post in this category, such as "Newsletter" for "Newsletters".
     */
    public function label(): string
    {
        return $this->singular_name ?: $this->name;
    }

    protected static function newFactory(): NewsCategoryFactory
    {
        return NewsCategoryFactory::new();
    }
}
