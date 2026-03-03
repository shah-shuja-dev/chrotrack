<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Repository\Loader;

use App\Entity\Worktype;
use App\Repository\Loader\WorktypeLoader;

/**
 * @covers \App\Repository\Loader\WorktypeLoader
 */
class WorktypeLoaderTest extends AbstractLoaderTest
{
    public function testLoadResults()
    {
        $em = $this->getEntityManagerMock(3);

        $sut = new WorktypeLoader($em);

        $entity = $this->createMock(Worktype::class);
        $entity->expects($this->once())->method('getId')->willReturn(1);

        $sut->loadResults([$entity]);
    }
}
