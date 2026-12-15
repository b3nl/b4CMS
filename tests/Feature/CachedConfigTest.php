<?php

declare(strict_types=1);

namespace b4CMS\Tests\Feature;

use b4CMS\Tests\TestCase;
use Illuminate\Testing\PendingCommand;

final class CachedConfigTest extends TestCase
{
    private function assertExitsWithSuccess(PendingCommand|int $command): void
    {
        self::assertInstanceOf(PendingCommand::class, $command);

        $command->assertExitCode(0);
    }

    public function test_the_default_config_is_cacheable(): void
    {
        $this->assertExitsWithSuccess($this->artisan('config:cache'));
        $this->assertExitsWithSuccess($this->artisan('config:clear'));
    }
}
