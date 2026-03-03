<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Event;

use App\Entity\Worktype;
use App\Event\WorktypeBudgetStatisticEvent;
use App\Model\WorktypeBudgetStatisticModel;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\Event\WorktypeBudgetStatisticEvent
 */
class WorktypeBudgetStatisticEventTest extends TestCase
{
    public function testStatistic()
    {
        $worktype = $this->createMock(Worktype::class);
        $worktype->expects($this->exactly(2))->method('getId')->willReturn(12);

        $model1 = new WorktypeBudgetStatisticModel($worktype);
        $model2 = new WorktypeBudgetStatisticModel(new Worktype());
        $models = [
            $model1,
            4 => $model2,
        ];
        $begin = new \DateTime('-1 years');
        $end = new \DateTime();

        $sut = new WorktypeBudgetStatisticEvent($models, $begin, $end);

        self::assertSame($models, $sut->getModels());
        self::assertNull($sut->getModel(1));
        self::assertSame($model1, $sut->getModel(12));
        self::assertSame($model2, $sut->getModel(4));
        self::assertSame($begin, $sut->getBegin());
        self::assertSame($end, $sut->getEnd());
    }
}
