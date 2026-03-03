<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Event;

use App\Entity\WorktypeMeta;
use App\Event\WorktypeMetaDisplayEvent;
use App\Event\MetaDisplayEventInterface;
use App\Repository\Query\WorktypeQuery;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\Event\AbstractMetaDisplayEvent
 * @covers \App\Event\WorktypeMetaDisplayEvent
 */
class WorktypeMetaDisplayEventTest extends TestCase
{
    public function testGetterAndSetter()
    {
        $query = new WorktypeQuery();
        $sut = new WorktypeMetaDisplayEvent($query, WorktypeMetaDisplayEvent::EXPORT);

        self::assertInstanceOf(MetaDisplayEventInterface::class, $sut);
        self::assertSame($sut->getQuery(), $query);
        self::assertIsArray($sut->getFields());
        self::assertEmpty($sut->getFields());
        self::assertEquals('export', $sut->getLocation());

        $sut->addField(new WorktypeMeta());
        $sut->addField(new WorktypeMeta());

        self::assertCount(2, $sut->getFields());
    }
}
