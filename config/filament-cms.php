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
    | override any of these, list them all. Enquiries covers forms as well, and
    | is only used if the website turns them on. Settings covers menus, site
    | details, notices and redirects, and is only used for those turned on.
    |
    */

    'permissions' => [
        'pages' => 'Manage Website Pages',
        'news' => 'Manage Website News',
        'documents' => 'Manage Website Documents',
        'links' => 'Manage Website Links',
        'enquiries' => 'Manage Website Enquiries',
        'settings' => 'Manage Website Settings',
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
