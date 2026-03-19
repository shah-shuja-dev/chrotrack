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
 * This event can be used, to dynamically add meta fields to worktypes
 */
final class WorktypeMetaDefinitionEvent extends Event
{
    public function __construct(private Worktype $entity)
    {
    }

    public function getEntity(): Worktype
    {
        return $this->entity;
    }
}
