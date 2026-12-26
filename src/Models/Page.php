<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    protected $table = 'cms_pages';

    protected $fillable = [
        'parent_id',
        'title',
        'slug',
        'content',
        'image',
        'meta_description',
        'show_in_menu',
        'sort_order',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'show_in_menu' => 'boolean',
            'content' => 'array',
        ];
    }

    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * Whether its blocks include a hero, which shows the page's main heading. If so, the
     * template shouldn't add another.
     */
    public function hasHero(): bool
    {
        return in_array('hero', array_column($this->content ?? [], 'type'), true);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    protected static function newFactory(): PageFactory
    {
        return PageFactory::new();
    }
}
