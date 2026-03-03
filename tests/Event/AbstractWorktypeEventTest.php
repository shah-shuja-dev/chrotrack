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
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\EventDispatcher\Event;

abstract class AbstractWorktypeEventTest extends TestCase
{
    abstract protected function createWorktypeEvent(Worktype $worktype): AbstractWorktypeEvent;

    public function testGetterAndSetter()
    {
        $worktype = new Worktype();
        $sut = $this->createWorktypeEvent($worktype);

        self::assertInstanceOf(Event::class, $sut);
        self::assertSame($worktype, $sut->getWorktype());
    }
}
