<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Repository\Query;

use App\Repository\Query\WorktypeQuery;
use App\Repository\Query\VisibilityInterface;

/**
 * @covers \App\Repository\Query\WorktypeQuery
 * @covers \App\Repository\Query\BaseQuery
 */
class WorktypeQueryTest extends BaseQueryTest
{
    public function testQuery(): void
    {
        $sut = new WorktypeQuery();

        $this->assertBaseQuery($sut, 'name');
        $this->assertInstanceOf(VisibilityInterface::class, $sut);

        $this->assertCustomer($sut);
        $this->assertProject($sut);

        $this->assertResetByFormError(new WorktypeQuery(), 'name');
    }
}
