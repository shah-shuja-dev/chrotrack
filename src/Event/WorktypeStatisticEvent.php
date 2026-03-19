<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Event;

use App\Entity\Worktype;
use App\Model\WorktypeStatistic;

final class WorktypeStatisticEvent extends AbstractWorktypeEvent
{
    private $statistic;
    private $begin;
    private $end;

    public function __construct(Worktype $worktype, WorktypeStatistic $statistic, \DateTime $begin = null, \DateTime $end = null)
    {
        parent::__construct($worktype);
        $this->statistic = $statistic;
        $this->begin = $begin;
        $this->end = $end;
    }

    public function getStatistic(): WorktypeStatistic
    {
        return $this->statistic;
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
