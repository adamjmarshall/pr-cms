<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    protected $table = 'cms_documents';

    protected $fillable = [
        'title',
        'category',
        'file',
        'sort_order',
    ];

    protected static function newFactory(): DocumentFactory
    {
        return DocumentFactory::new();
    }
}
