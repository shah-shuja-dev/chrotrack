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
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Base event class to used with worktype manipulations.
 */
abstract class AbstractWorktypeEvent extends Event
{
    public function __construct(private Worktype $worktype)
    {
    }

    public function getWorktype(): Worktype
    {
        return $this->worktype;
    }
}
