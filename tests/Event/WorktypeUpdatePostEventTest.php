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
use App\Event\WorktypeUpdatePostEvent;

/**
 * @covers \App\Event\AbstractWorktypeEvent
 * @covers \App\Event\WorktypeUpdatePostEvent
 */
class WorktypeUpdatePostEventTest extends AbstractWorktypeEventTest
{
    protected function createWorktypeEvent(Worktype $worktype): AbstractWorktypeEvent
    {
        return new WorktypeUpdatePostEvent($worktype);
    }
}
