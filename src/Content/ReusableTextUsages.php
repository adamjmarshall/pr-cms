<?php

namespace AdamMarshall\FilamentCms\Content;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;

/**
 * Finds where reusable text is used.
 */
class ReusableTextUsages extends ContentUsages
{
    /** The name of the field that chooses a piece of reusable text, wherever it is. */
    public const KEY = 'reusable_text';

    protected static function websiteModels(FilamentCmsPlugin $plugin): array
    {
        return $plugin->getReusableTextModels();
    }
}
