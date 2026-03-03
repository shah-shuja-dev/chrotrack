<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Worktype;

use App\Worktype\WorktypeService;
use App\Entity\Worktype;
use App\Entity\Project;
use App\Event\WorktypeCreateEvent;
use App\Event\WorktypeCreatePostEvent;
use App\Event\WorktypeCreatePreEvent;
use App\Event\WorktypeMetaDefinitionEvent;
use App\Event\WorktypeUpdatePostEvent;
use App\Event\WorktypeUpdatePreEvent;
use App\Repository\WorktypeRepository;
use App\Validator\ValidationFailedException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @covers \App\Worktype\WorktypeService
 */
class WorktypeServiceTest extends TestCase
{
    private function getSut(
        ?EventDispatcherInterface $dispatcher = null,
        ?ValidatorInterface $validator = null,
        ?WorktypeRepository $repository = null
    ): WorktypeService {
        if ($repository === null) {
            $repository = $this->createMock(WorktypeRepository::class);
        }

        if ($dispatcher === null) {
            $dispatcher = $this->createMock(EventDispatcherInterface::class);
        }

        if ($validator === null) {
            $validator = $this->createMock(ValidatorInterface::class);
            $validator->method('validate')->willReturn(new ConstraintViolationList());
        }

        $service = new WorktypeService($repository, $dispatcher, $validator);

        return $service;
    }

    public function testCannotSavePersistedProjectAsNew()
    {
        $project = $this->createMock(Worktype::class);
        $project->expects($this->once())->method('getId')->willReturn(1);

        $sut = $this->getSut();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot create worktype, already persisted');

        $sut->saveNewWorktype($project);
    }

    public function testsaveNewWorktypeHasValidationError()
    {
        $constraints = new ConstraintViolationList();
        $constraints->add(new ConstraintViolation('toooo many tests', 'abc.def', [], '$root', 'begin', 4, null, null, null, '$cause'));

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->method('validate')->willReturn($constraints);

        $sut = $this->getSut(null, $validator);

        $this->expectException(ValidationFailedException::class);
        $this->expectExceptionMessage('Validation Failed');

        $sut->saveNewWorktype(new Worktype());
    }

    public function testUpdateDispatchesEvents()
    {
        $project = $this->createMock(Worktype::class);
        $project->method('getId')->willReturn(1);

        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->expects($this->exactly(2))->method('dispatch')->willReturnCallback(function ($event) use ($project) {
            if ($event instanceof WorktypeUpdatePostEvent) {
                self::assertSame($project, $event->getWorktype());
            } elseif ($event instanceof WorktypeUpdatePreEvent) {
                self::assertSame($project, $event->getWorktype());
            } else {
                $this->fail('Invalid event received');
            }

            return $event;
        });

        $sut = $this->getSut($dispatcher);

        $sut->updateWorktype($project);
    }

    public function testcreateNewWorktypeDispatchesEvents()
    {
        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->expects($this->exactly(2))->method('dispatch')->willReturnCallback(function ($event) {
            if ($event instanceof WorktypeMetaDefinitionEvent) {
                self::assertInstanceOf(Worktype::class, $event->getEntity());
            } elseif ($event instanceof WorktypeCreateEvent) {
                self::assertInstanceOf(Worktype::class, $event->getWorktype());
            } else {
                $this->fail('Invalid event received');
            }

            return $event;
        });

        $sut = $this->getSut($dispatcher);

        $project = new Project();
        $worktype = $sut->createNewWorktype($project);

        self::assertSame($project, $worktype->getProject());
    }

    public function testsaveNewWorktypeDispatchesEvents()
    {
        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->expects($this->exactly(2))->method('dispatch')->willReturnCallback(function ($event) {
            if ($event instanceof WorktypeCreatePreEvent) {
                self::assertInstanceOf(Worktype::class, $event->getWorktype());
            } elseif ($event instanceof WorktypeCreatePostEvent) {
                self::assertInstanceOf(Worktype::class, $event->getWorktype());
            } else {
                $this->fail('Invalid event received');
            }

            return $event;
        });

        $sut = $this->getSut($dispatcher);

        $worktype = new Worktype();
        $sut->saveNewWorktype($worktype);
    }

    public function testcreateNewWorktypeWithoutCustomer()
    {
        $sut = $this->getSut();

        $project = $sut->createNewWorktype();
        self::assertNull($project->getProject());

        $project = $sut->createNewWorktype();
        self::assertNull($project->getProject());
    }
}
