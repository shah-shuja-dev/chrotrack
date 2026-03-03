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
use App\Event\WorktypeDetailControllerEvent;

/**
 * @covers \App\Event\AbstractWorktypeEvent
 * @covers \App\Event\WorktypeDetailControllerEvent
 */
class WorktypeDetailControllerEventTest extends AbstractWorktypeEventTest
{
    protected function createWorktypeEvent(Worktype $worktype): AbstractWorktypeEvent
    {
        return new WorktypeDetailControllerEvent($worktype);
    }

    public function testController(): void
    {
        /** @var WorktypeDetailControllerEvent $event */
        $event = $this->createWorktypeEvent(new Worktype());
        $event->addController('Foo\\Bar::helloWorld');
        $this->assertEquals(['Foo\\Bar::helloWorld'], $event->getController());
    }
}
