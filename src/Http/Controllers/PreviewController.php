<?php

namespace AdamMarshall\FilamentCms\Http\Controllers;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Previews;
use Illuminate\Support\Facades\Gate;

class PreviewController
{
    public function __invoke(string $token): mixed
    {
        $record = Previews::find($token);
        abort_if($record === null, 404);

        Gate::authorize('viewAny', $record::class);

        $plugin = FilamentCmsPlugin::get();
        abort_unless($plugin->canPreview($record::class), 404);

        return $plugin->renderPreview($record);
    }
}
