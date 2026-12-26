<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Content\ReusableTextUsages;
use AdamMarshall\FilamentCms\Database\Factories\ReusableTextFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Text that is written once and shown in many places.
 */
class ReusableText extends Model
{
    /** @use HasFactory<ReusableTextFactory> */
    use HasFactory;

    protected $table = 'cms_reusable_texts';

    protected $fillable = [
        'title',
        'note',
        'body',
    ];

    protected static function booted(): void
    {
        // The CMS explains why before it gets this far. This makes sure nothing else can leave
        // a gap on the website either: `delete()` returns false and the text is kept.
        static::deleting(fn (self $text): ?bool => ReusableTextUsages::for($text)->isEmpty() ? null : false);
    }

    /**
     * What editors see when choosing one, as different texts can have the same title.
     */
    public function label(): string
    {
        return filled($this->note) ? "{$this->title} ({$this->note})" : $this->title;
    }

    protected static function newFactory(): ReusableTextFactory
    {
        return ReusableTextFactory::new();
    }
}
