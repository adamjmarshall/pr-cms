<?php

namespace AdamMarshall\FilamentCms\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The website's contact details. There's only ever one row.
 */
class SiteDetails extends Model
{
    protected $table = 'cms_site_details';

    protected $fillable = [
        'phone',
        'email',
        'address',
        'social_links',
    ];

    protected $attributes = [
        'social_links' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
        ];
    }

    /**
     * Everything is empty until an editor fills it in.
     */
    public static function current(): static
    {
        return static::query()->oldest('id')->firstOrNew();
    }

    /**
     * For the `href` of a link that calls the number.
     */
    public function phoneUrl(): ?string
    {
        // A "(0)" is only for people reading the number: it isn't dialled after a country code.
        $number = preg_replace('/^(\s*\+.*?)\(0\)/', '$1', $this->phone ?? '');
        $number = preg_replace('/[^\d+]/', '', $number);

        return $number === '' ? null : "tel:{$number}";
    }
}
