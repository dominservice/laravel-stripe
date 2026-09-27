<?php

declare(strict_types=1);

namespace Dominservice\LaraStripe\Tests;

use Dominservice\LaraStripe\ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ServiceProvider::class,
        ];
    }
}
