<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Model;

use App\Entity\Worktype;
use App\Entity\EntityWithBudget;
use App\Model\WorktypeBudgetStatisticModel;
use App\Model\BudgetStatisticModel;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\Model\WorktypeBudgetStatisticModel
 */
class WorktypeBudgetStatisticModelTest extends TestCase
{
    /**
     * @param EntityWithBudget $entity
     * @return WorktypeBudgetStatisticModel
     */
    protected function getSut(EntityWithBudget $entity): BudgetStatisticModel
    {
        \assert($entity instanceof Worktype);

        return new WorktypeBudgetStatisticModel($entity);
    }

    protected function getEntity(): EntityWithBudget
    {
        return new Worktype();
    }

    public function testAdditionals()
    {
        $entity = $this->getEntity();
        $sut = $this->getSut($entity);

        self::assertInstanceOf(Worktype::class, $sut->getEntity());
        self::assertSame($entity, $sut->getEntity());
        self::assertSame($entity, $sut->getWorktype());
    }
}
