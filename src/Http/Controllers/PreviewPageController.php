<?php

namespace AdamMarshall\FilamentCms\Http\Controllers;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\PagePreviews;
use Illuminate\Support\Facades\Gate;

class PreviewPageController
{
    public function __invoke(string $token): mixed
    {
        Gate::authorize('viewAny', Page::class);

        $plugin = FilamentCmsPlugin::get();
        abort_unless($plugin->canPreviewPages(), 404);

        $page = PagePreviews::find($token);
        abort_if($page === null, 404);

        return $plugin->renderPagePreview($page);
    }
}
