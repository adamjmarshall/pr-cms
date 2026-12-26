<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storage Disk
    |--------------------------------------------------------------------------
    |
    | The filesystem disk that images and documents are uploaded to. The public
    | website links straight to these files, so it must be publicly readable.
    |
    */

    'disk' => env('CMS_DISK', 'cms'),

    /*
    |--------------------------------------------------------------------------
    | Permission Names
    |--------------------------------------------------------------------------
    |
    | Checked with the signed-in user's `can()` method, so they work with
    | spatie/laravel-permission or any other Gate-based authorization. If you
    | override any of these, list all four.
    |
    */

    'permissions' => [
        'pages' => 'Manage Website Pages',
        'news' => 'Manage Website News',
        'documents' => 'Manage Website Documents',
        'links' => 'Manage Website Links',
    ],

    /*
    |--------------------------------------------------------------------------
    | Reserved Slugs
    |--------------------------------------------------------------------------
    |
    | Slugs pages can't use, because the website has its own routes there
    | (e.g. "news" or "contact").
    |
    */

    'reserved_slugs' => [],

    /*
    |--------------------------------------------------------------------------
    | Document Route
    |--------------------------------------------------------------------------
    |
    | The name of the website's route for opening a document, which is given its
    | `slug`. Editors are shown the links once this is set.
    |
    */

    'document_route' => null,

];
