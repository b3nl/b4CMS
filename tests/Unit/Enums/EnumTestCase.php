<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Enums;

use b4CMS\Tests\TestCase;
use BackedEnum;

/**
 * Locks the case names and backing values of an enum: every enum test only supplies its class and its golden map.
 */
abstract class EnumTestCase extends TestCase
{
    /**
     * Returns the enum under test.
     *
     * @return class-string<BackedEnum>
     */
    abstract protected function getEnumClass(): string;

    /**
     * Returns the expected map of case names to backing values, in declaration order.
     *
     * @return array<string, int|string>
     */
    abstract protected function getExpectedNameValueMap(): array;

    public function testCasesExposeTheExpectedNameValueMap(): void
    {
        $actual = [];

        foreach ($this->getEnumClass()::cases() as $case) {
            $actual[$case->name] = $case->value;
        }

        self::assertSame($this->getExpectedNameValueMap(), $actual);
    }
}
