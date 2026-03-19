<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Calendar;

use App\Entity\Worktype;
use App\Entity\Project;
use App\Entity\Timesheet;

/**
 * @internal
 */
final class TimesheetEntry implements DragAndDropEntry
{
    public function __construct(private Timesheet $timesheet, private string $color, private bool $copy = false)
    {
    }

    public function getData(): array
    {
        $data = [
            'worktype' => $this->timesheet->getWorktype()?->getId(),
            'project' => $this->timesheet->getProject()?->getId(),
        ];

        if ($this->copy) {
            $tags = null;
            if (!empty($this->timesheet->getTagsAsArray())) {
                $tags = implode(',', $this->timesheet->getTagsAsArray());
            }

            $data['description'] = $this->timesheet->getDescription();
            $data['tags'] = $tags;
        }

        return $data;
    }

    public function getTitle(): string
    {
        if ($this->timesheet->getWorktype() !== null && $this->timesheet->getWorktype()->getName() !== null) {
            return $this->timesheet->getWorktype()->getName();
        }

        if (null !== $this->timesheet->getProject() && $this->timesheet->getProject()->getName() !== null) {
            return $this->timesheet->getProject()->getName();
        }

        return $this->timesheet->getDescription() ?? '';
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function getBlockName(): ?string
    {
        return 'dd_timesheet';
    }

    public function getWorktype(): ?Worktype
    {
        return $this->timesheet->getWorktype();
    }

    public function getProject(): ?Project
    {
        return $this->timesheet->getProject();
    }
}
