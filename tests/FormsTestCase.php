<?php

namespace AdamMarshall\FilamentCms\Tests;

use Filament\Infolists\InfolistsServiceProvider;

/**
 * A website that has turned enquiry forms on.
 */
class FormsTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [InfolistsServiceProvider::class, ...parent::getPackageProviders($app)];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('testing.forms', true);
    }
}
