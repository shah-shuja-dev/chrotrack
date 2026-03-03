<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Event;

use App\Entity\Worktype;
use App\Event\WorktypeMetaDefinitionEvent;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\Event\WorktypeMetaDefinitionEvent
 */
class WorktypeMetaDefinitionEventTest extends TestCase
{
    public function testGetterAndSetter()
    {
        $worktype = new Worktype();
        $sut = new WorktypeMetaDefinitionEvent($worktype);
        $this->assertSame($worktype, $sut->getEntity());
    }
}
