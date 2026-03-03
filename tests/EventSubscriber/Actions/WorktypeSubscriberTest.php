<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\EventSubscriber\Actions;

use App\EventSubscriber\Actions\WorktypeSubscriber;

/**
 * @covers \App\EventSubscriber\Actions\WorktypeSubscriber
 */
class WorktypeSubscriberTest extends AbstractActionsSubscriberTest
{
    public function testEventName()
    {
        $this->assertGetSubscribedEvent(WorktypeSubscriber::class, 'worktype');
    }
}
