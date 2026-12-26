<?php

namespace AdamMarshall\FilamentCms\Tests;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\NewsPost;

/**
 * A website that has turned richer news on.
 */
class NewsTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('testing.plugin', fn (FilamentCmsPlugin $plugin) => $plugin->richNews());
    }

    protected function setUp(): void
    {
        parent::setUp();

        FilamentCmsPlugin::get()
            ->imageLibrary()
            ->previewNewsPostsUsing(fn (NewsPost $post) => view('test::rich-news-post', ['post' => $post]));
    }
}
