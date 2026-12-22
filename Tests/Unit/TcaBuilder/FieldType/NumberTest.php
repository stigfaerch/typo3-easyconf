<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Tests\Unit\TcaBuilder\FieldType;

use Buepro\Easyconf\TcaBuilder\FieldType\Number;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class NumberTest extends UnitTestCase
{
    public function testConfigUsesTypeNumber(): void
    {
        $config = Number::create('width')->range(0, 500)->__invoke()['config'];
        self::assertSame('number', $config['type']);
        self::assertSame(['lower' => 0, 'upper' => 500], $config['range']);
        self::assertArrayNotHasKey('nullable', $config);
    }

    public function testNullable(): void
    {
        self::assertTrue(Number::create('padding')->nullable()->__invoke()['config']['nullable']);
    }
}
