<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\LinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Link extends Model
{
    /** @use HasFactory<LinkFactory> */
    use HasFactory;

    protected $table = 'cms_links';

    protected $fillable = [
        'title',
        'url',
        'description',
        'sort_order',
    ];

    protected static function newFactory(): LinkFactory
    {
        return LinkFactory::new();
    }
}
