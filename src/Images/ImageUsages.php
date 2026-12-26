<?php

namespace AdamMarshall\FilamentCms\Images;

use AdamMarshall\FilamentCms\Content\ContentUsages;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;

/**
 * Finds where library images are used.
 */
class ImageUsages extends ContentUsages
{
    /** What the image picker calls the image's ID, wherever its value is stored. */
    public const KEY = 'library_image';

    protected static function websiteModels(FilamentCmsPlugin $plugin): array
    {
        return $plugin->getImageLibraryModels();
    }
}
