<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Model;

use App\Entity\Worktype;
use App\Model\WorktypeStatistic;

/**
 * @covers \App\Model\WorktypeStatistic
 */
class WorktypeStatisticTest extends AbstractTimesheetCountedStatisticTest
{
    public function testDefaultValues()
    {
        $this->assertDefaultValues(new WorktypeStatistic());
    }

    public function testSetter()
    {
        $this->assertSetter(new WorktypeStatistic());
    }

    public function testJsonSerialize()
    {
        $this->assertJsonSerialize(new WorktypeStatistic());
    }

    public function testAdditionalSetter()
    {
        $sut = new WorktypeStatistic();
        self::assertNull($sut->getWorktype());
        self::assertNull($sut->getColor());
        self::assertNull($sut->getName());

        $worktype = new Worktype();
        $sut->setWorktype($worktype);
        $this->assertEquals($worktype, $sut->getWorktype());

        self::assertNull($sut->getColor());
        self::assertNull($sut->getName());

        $worktype->setName('FOO');
        self::assertEquals('FOO', $sut->getName());

        $worktype->setColor('#000000');
        self::assertEquals('#000000', $sut->getColor());

        $json = $sut->jsonSerialize();
        self::assertEquals('FOO', $json['name']);
        self::assertEquals('#000000', $json['color']);
    }
}
