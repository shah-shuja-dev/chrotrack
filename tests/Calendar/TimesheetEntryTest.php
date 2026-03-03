<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Calendar;

use App\Calendar\TimesheetEntry;
use App\Entity\Worktype;
use App\Entity\Project;
use App\Entity\Tag;
use App\Entity\Timesheet;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\Calendar\TimesheetEntry
 */
class TimesheetEntryTest extends TestCase
{
    public function testConstruct()
    {
        $project = new Project();
        $worktype = new Worktype();
        $worktype->setName('a wonderful worktype!!');
        $worktype->setProject($project);
        $timesheet = new Timesheet();
        $timesheet->setWorktype($worktype);
        $timesheet->setProject($project);
        $timesheet->setDescription('hello foo bar');
        $timesheet->addTag((new Tag())->setName('bulb'));
        $timesheet->addTag((new Tag())->setName('action test'));

        $expectedData = [
            'worktype' => null,
            'project' => null,
        ];

        $sut = new TimesheetEntry($timesheet, '#cccccc');

        $this->assertEquals('a wonderful worktype!!', $sut->getTitle());
        $this->assertEquals('#cccccc', $sut->getColor());
        $this->assertSame($project, $sut->getProject());
        $this->assertSame($worktype, $sut->getWorktype());
        $this->assertEquals('dd_timesheet', $sut->getBlockName());
        $this->assertEquals($expectedData, $sut->getData());

        $expectedData = [
            'worktype' => null,
            'project' => null,
            'tags' => 'bulb,action test',
            'description' => 'hello foo bar',
        ];

        $sut = new TimesheetEntry($timesheet, '#cccccc', true);

        $this->assertEquals($expectedData, $sut->getData());
    }

    public function testEmpty()
    {
        $timesheet = new Timesheet();

        $expectedData = [
            'worktype' => null,
            'project' => null,
        ];

        $sut = new TimesheetEntry($timesheet, '#ddd');

        $this->assertEquals('', $sut->getTitle());
        $this->assertEquals('#ddd', $sut->getColor());
        $this->assertNull($sut->getProject());
        $this->assertNull($sut->getWorktype());
        $this->assertEquals($expectedData, $sut->getData());
    }

    public function testGetTitle()
    {
        $project = new Project();
        $project->setName('sdfsdf');
        $timesheet = new Timesheet();
        $timesheet->setProject($project);

        $sut = new TimesheetEntry($timesheet, '#ddd');
        self::assertEquals('sdfsdf', $sut->getTitle());

        $project = new Project();
        $timesheet = new Timesheet();
        $timesheet->setProject($project);

        $sut = new TimesheetEntry($timesheet, '#ddd');
        self::assertEquals('', $sut->getTitle());

        $project = new Project();
        $timesheet = new Timesheet();
        $timesheet->setDescription('fooooo');
        $timesheet->setProject($project);

        $sut = new TimesheetEntry($timesheet, '#ddd');
        self::assertEquals('fooooo', $sut->getTitle());
    }
}
