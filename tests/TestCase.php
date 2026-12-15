<?php

declare(strict_types=1);

namespace b4CMS\Tests;

use b4CMS\B4CMSServiceProvider;
use b4CMS\Http\CacheProfiles\CachePublicResponses;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Override;
use Spatie\ResponseCache\ResponseCacheServiceProvider;
use Spatie\ResponseCache\Serializers\RawBodySerializer;

abstract class TestCase extends BaseTestCase
{
    /**
     * Loads the migration of the package, as a site would after publishing it.
     *
     * @return void
     */
    #[Override]
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    /**
     * Runs the application as the site does: with foreign keys, in German and Berlin time, the blog as internal host,
     * and the response cache on an array store with the b4CMS cache profile.
     *
     * @param Application $app
     *
     * @return void
     */
    #[Override]
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);
        $app['config']->set('b4cms.description', 'A blog about e-commerce.');
        $app['config']->set('b4cms.author', 'Jane Doe');
        $app['config']->set('b4cms.author_url', 'https://example.com/jane');
        $app['config']->set('b4cms.locale', 'de');
        $app['config']->set('b4cms.timezone', 'Europe/Berlin');
        $app['config']->set('b4cms.internal_hosts', ['ecommerce-developer.de', 'www.ecommerce-developer.de']);
        $app['config']->set('responsecache.enabled', true);
        $app['config']->set('responsecache.cache', ['store' => 'array', 'lifetime_in_seconds' => 3600, 'tag' => '']);
        $app['config']->set('responsecache.cache_profile', CachePublicResponses::class);
        $app['config']->set('responsecache.serializer', RawBodySerializer::class);
        $app['config']->set('responsecache.replacers', []);
    }

    /**
     * The providers the test application registers.
     *
     * @param Application $app
     *
     * @return string[]
     */
    #[Override]
    protected function getPackageProviders($app): array
    {
        return [B4CMSServiceProvider::class, ResponseCacheServiceProvider::class];
    }
}
