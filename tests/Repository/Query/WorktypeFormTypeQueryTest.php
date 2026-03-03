<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Repository\Query;

use App\Entity\Worktype;
use App\Repository\Query\WorktypeFormTypeQuery;

/**
 * @covers \App\Repository\Query\WorktypeFormTypeQuery
 * @covers \App\Repository\Query\BaseFormTypeQuery
 */
class WorktypeFormTypeQueryTest extends BaseFormTypeQueryTest
{
    public function testQuery(): void
    {
        $sut = new WorktypeFormTypeQuery();

        self::assertTrue($sut->isGlobalsOnly());

        $this->assertBaseQuery($sut);

        self::assertFalse($sut->isGlobalsOnly());

        $worktype = new Worktype();
        self::assertNull($sut->getWorktypeToIgnore());
        self::assertInstanceOf(WorktypeFormTypeQuery::class, $sut->setWorktypeToIgnore($worktype));
        self::assertSame($worktype, $sut->getWorktypeToIgnore());
    }
}
