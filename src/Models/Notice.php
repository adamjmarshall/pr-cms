<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\NoticeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A short message for the bar across the top of the website.
 */
class Notice extends Model
{
    /** @use HasFactory<NoticeFactory> */
    use HasFactory;

    /**
     * Editors enter dates in this timezone, whichever one the app stores them in.
     */
    public const TIMEZONE = 'Europe/London';

    protected $table = 'cms_notices';

    protected $fillable = [
        'message',
        'link_label',
        'link_url',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * The notice to show now. If several overlap, it's the one that started most recently.
     */
    public static function current(): ?static
    {
        return static::query()
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->latest('starts_at')
            ->latest('id')
            ->first();
    }

    public function status(): string
    {
        return match (true) {
            $this->starts_at->isFuture() => 'Scheduled',
            $this->ends_at->isFuture() => 'Showing',
            default => 'Ended',
        };
    }

    protected static function newFactory(): NoticeFactory
    {
        return NoticeFactory::new();
    }
}
