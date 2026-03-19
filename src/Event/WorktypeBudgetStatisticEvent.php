<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Event;

use App\Model\WorktypeBudgetStatisticModel;

final class WorktypeBudgetStatisticEvent
{
    /**
     * @param WorktypeBudgetStatisticModel[] $models
     * @param \DateTime|null $begin
     * @param \DateTime|null $end
     */
    public function __construct(private array $models, private ?\DateTime $begin = null, private ?\DateTime $end = null)
    {
    }

    public function getModel(int $worktypeId): ?WorktypeBudgetStatisticModel
    {
        if (isset($this->models[$worktypeId])) {
            return $this->models[$worktypeId];
        }

        foreach ($this->models as $model) {
            if ($model->getWorktype()->getId() === $worktypeId) {
                return $model;
            }
        }

        return null;
    }

    /**
     * @return WorktypeBudgetStatisticModel[]
     */
    public function getModels(): array
    {
        return $this->models;
    }

    public function getBegin(): ?\DateTime
    {
        return $this->begin;
    }

    public function getEnd(): ?\DateTime
    {
        return $this->end;
    }
}
