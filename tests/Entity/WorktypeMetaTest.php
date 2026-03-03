<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Entity;

use App\Entity\Worktype;
use App\Entity\WorktypeMeta;
use App\Entity\EntityWithMetaFields;
use App\Entity\MetaTableTypeInterface;
use App\Entity\Timesheet;

/**
 * @covers \App\Entity\WorktypeMeta
 */
class WorktypeMetaTest extends AbstractMetaEntityTest
{
    protected function getEntity(): EntityWithMetaFields
    {
        return new Worktype();
    }

    protected function getMetaEntity(): MetaTableTypeInterface
    {
        return new WorktypeMeta();
    }

    public function testSetEntityThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected instanceof Worktype, received "App\Entity\Timesheet"');

        $sut = new WorktypeMeta();
        $sut->setEntity(new Timesheet());
    }
}
