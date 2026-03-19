<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Event;

use App\Entity\Timesheet;
use App\Entity\User;
use Symfony\Contracts\EventDispatcher\Event;

final class RecentWorktypeEvent extends Event
{
    /**
     * @param User $user
     * @param Timesheet[] $recentWorktypes
     */
    public function __construct(private User $user, private array $recentWorktypes)
    {
    }

    public function getUser(): User
    {
        return $this->user;
    }

    /**
     * @return Timesheet[]
     */
    public function getRecentWorktypes(): array
    {
        return array_values($this->recentWorktypes);
    }

    public function addRecentWorktype(Timesheet $recentWorktype): RecentWorktypeEvent
    {
        $this->recentWorktypes[] = $recentWorktype;

        return $this;
    }

    public function removeRecentWorktype(Timesheet $recentWorktype): bool
    {
        $key = array_search($recentWorktype, $this->recentWorktypes, true);
        if (false === $key) {
            return false;
        }

        unset($this->recentWorktypes[$key]);

        return true;
    }
}
