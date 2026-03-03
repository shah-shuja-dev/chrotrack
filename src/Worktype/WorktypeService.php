<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Worktype;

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
use InvalidArgumentException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @final
 */
class WorktypeService
{
    public function __construct(private WorktypeRepository $repository, private EventDispatcherInterface $dispatcher, private ValidatorInterface $validator)
    {
    }

    public function createNewWorktype(?Project $project = null): Worktype
    {
        $worktype = new Worktype();

        if ($project !== null) {
            $worktype->setProject($project);
        }

        $this->dispatcher->dispatch(new WorktypeMetaDefinitionEvent($worktype));
        $this->dispatcher->dispatch(new WorktypeCreateEvent($worktype));

        return $worktype;
    }

    public function saveNewWorktype(Worktype $worktype): Worktype
    {
        if (null !== $worktype->getId()) {
            throw new InvalidArgumentException('Cannot create worktype, already persisted');
        }

        $this->validateWorktype($worktype);

        $this->dispatcher->dispatch(new WorktypeCreatePreEvent($worktype));
        $this->repository->saveWorktype($worktype);
        $this->dispatcher->dispatch(new WorktypeCreatePostEvent($worktype));

        return $worktype;
    }

    /**
     * @param Worktype $worktype
     * @param string[] $groups
     * @throws ValidationFailedException
     */
    private function validateWorktype(Worktype $worktype, array $groups = []): void
    {
        $errors = $this->validator->validate($worktype, null, $groups);

        if ($errors->count() > 0) {
            throw new ValidationFailedException($errors, 'Validation Failed');
        }
    }

    public function updateWorktype(Worktype $worktype): Worktype
    {
        $this->validateWorktype($worktype);

        $this->dispatcher->dispatch(new WorktypeUpdatePreEvent($worktype));
        $this->repository->saveWorktype($worktype);
        $this->dispatcher->dispatch(new WorktypeUpdatePostEvent($worktype));

        return $worktype;
    }

    public function findWorktypeByName(string $name, ?Project $project = null): ?Worktype
    {
        return $this->repository->findOneBy(['project' => $project?->getId(), 'name' => $name]);
    }
}
