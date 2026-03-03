<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Project;

use App\Entity\WorktypeRate;
use App\Entity\Project;
use App\Entity\ProjectRate;
use App\Repository\WorktypeRateRepository;
use App\Repository\WorktypeRepository;
use App\Repository\ProjectRateRepository;

final class ProjectDuplicationService
{
    public function __construct(
        private ProjectService $projectService,
        private WorktypeRepository $worktypeRepository,
        private ProjectRateRepository $projectRateRepository,
        private WorktypeRateRepository $worktypeRateRepository
    ) {
    }

    public function duplicate(Project $project, string $newName): Project
    {
        $newProject = clone $project;
        $newProject->setName($newName);

        foreach ($project->getTeams() as $team) {
            $newProject->addTeam($team);
        }

        foreach ($project->getMetaFields() as $metaField) {
            $newMetaField = clone $metaField;
            $newMetaField->setEntity($newProject);
            $newProject->setMetaField($newMetaField);
        }

        if (null !== $project->getEnd()) {
            $newProject->setStart(clone $project->getEnd());
            $newProject->setEnd(null);
        }

        $this->projectService->saveNewProject($newProject);

        foreach ($this->projectRateRepository->getRatesForProject($project) as $rate) {
            /** @var ProjectRate $newRate */
            $newRate = clone $rate;
            $newRate->setProject($newProject);
            $this->projectRateRepository->saveRate($newRate);
        }

        $allWorktypes = $this->worktypeRepository->findByProject($project);
        foreach ($allWorktypes as $worktype) {
            $newWorktype = clone $worktype;
            $newWorktype->setProject($newProject);
            foreach ($worktype->getMetaFields() as $metaField) {
                $newMetaField = clone $metaField;
                $newMetaField->setEntity($newWorktype);
                $newWorktype->setMetaField($newMetaField);
            }

            $this->worktypeRepository->saveWorktype($newWorktype);

            foreach ($this->worktypeRateRepository->getRatesForWorktype($worktype) as $rate) {
                /** @var WorktypeRate $newRate */
                $newRate = clone $rate;
                $newRate->setWorktype($newWorktype);
                $this->worktypeRateRepository->saveRate($newRate);
            }
        }

        return $newProject;
    }
}
