<?php

namespace AdamMarshall\FilamentCms\Tests;

/**
 * A website that has turned the section blocks and reusable text on.
 */
class SectionsTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('testing.sections', true);
    }
}
