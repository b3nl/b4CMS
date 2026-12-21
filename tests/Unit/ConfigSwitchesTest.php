<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit;

use b4CMS\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ConfigSwitchesTest extends TestCase
{
    /**
     * Loads the default config file of the package afresh, so it reads the environment as it is now.
     *
     * @return array<mixed>
     */
    private function loadConfig(): array
    {
        $config = require dirname(__DIR__, 2) . '/config/b4cms.php';
        self::assertIsArray($config);

        return $config;
    }

    /**
     * The boolean switches of the config that an environment variable can set.
     *
     * @return array<string, array{string}>
     */
    public static function provideSwitches(): array
    {
        return [
            'auto import' => ['auto_import'],
            'listing scheduled posts' => ['list_scheduled_posts'],
        ];
    }

    #[DataProvider('provideSwitches')]
    public function testAnEnvironmentSwitchSetToOneIsReadAsBoolean(string $key): void
    {
        $name = 'B4CMS_' . strtoupper($key);
        putenv("{$name}=1");

        try {
            $value = $this->loadConfig()[$key];
        } finally {
            putenv($name);
        }

        config(['b4cms.' . $key => $value]);

        self::assertTrue(config()->boolean('b4cms.' . $key));
    }

    public function testTheHomePageListsTheFeaturedPostsApartByDefault(): void
    {
        self::assertTrue($this->loadConfig()['home_featured_posts']);
    }

    public function testTheSwitchesAreOffByDefault(): void
    {
        $config = $this->loadConfig();

        self::assertFalse($config['auto_import']);
        self::assertFalse($config['list_scheduled_posts']);
    }
}
