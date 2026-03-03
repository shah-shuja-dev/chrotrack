<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Repository\Query;

use App\Entity\Worktype;
use App\Entity\Project;

final class WorktypeFormTypeQuery extends BaseFormTypeQuery
{
    private ?Worktype $worktypeToIgnore = null;

    /**
     * @param Worktype|array<Worktype>|int|null $worktype
     * @param Project|array<Project>|int|null $project
     */
    public function __construct(Worktype|array|int|null $worktype = null, Project|array|int|null $project = null)
    {
        if (null !== $worktype) {
            if (!\is_array($worktype)) {
                $worktype = [$worktype];
            }
            $this->setWorktypes($worktype);
        }

        if (null !== $project) {
            if (!\is_array($project)) {
                $project = [$project];
            }
            $this->setProjects($project);
        }
    }

    /**
     * @return Worktype|null
     */
    public function getWorktypeToIgnore(): ?Worktype
    {
        return $this->worktypeToIgnore;
    }

    public function setWorktypeToIgnore(Worktype $worktypeToIgnore): WorktypeFormTypeQuery
    {
        $this->worktypeToIgnore = $worktypeToIgnore;

        return $this;
    }

    public function isGlobalsOnly(): bool
    {
        if ($this->hasProjects()) {
            return false;
        }

        if (!$this->hasWorktypes()) {
            return true;
        }

        foreach ($this->getWorktypes() as $worktype) {
            // this is a potential problem, if only IDs were set
            if ($worktype instanceof Worktype && !$worktype->isGlobal()) {
                return false;
            }
        }

        return true;
    }
}
