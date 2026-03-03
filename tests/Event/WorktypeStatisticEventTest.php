<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Event;

use App\Entity\Worktype;
use App\Event\AbstractWorktypeEvent;
use App\Event\WorktypeStatisticEvent;
use App\Model\WorktypeStatistic;

/**
 * @covers \App\Event\AbstractWorktypeEvent
 * @covers \App\Event\WorktypeStatisticEvent
 */
class WorktypeStatisticEventTest extends AbstractWorktypeEventTest
{
    protected function createWorktypeEvent(Worktype $worktype): AbstractWorktypeEvent
    {
        return new WorktypeStatisticEvent($worktype, new WorktypeStatistic());
    }

    public function testStatistic()
    {
        $worktype = new Worktype();
        $statistic = new WorktypeStatistic();
        $sut = new WorktypeStatisticEvent($worktype, $statistic);

        self::assertSame($statistic, $sut->getStatistic());
        self::assertSame($worktype, $sut->getWorktype());
        self::assertNull($sut->getBegin());
        self::assertNull($sut->getEnd());

        $begin = new \DateTime('2020-08-08 12:34:56');
        $end = new \DateTime('2020-09-08 12:34:56');
        $sut = new WorktypeStatisticEvent($worktype, $statistic, $begin, $end);
        self::assertSame($begin, $sut->getBegin());
        self::assertSame($end, $sut->getEnd());
    }
}
