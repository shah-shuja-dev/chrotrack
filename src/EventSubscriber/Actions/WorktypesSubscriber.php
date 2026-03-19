<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\EventSubscriber\Actions;

use App\Event\PageActionsEvent;

final class WorktypesSubscriber extends AbstractActionsSubscriber
{
    public static function getActionName(): string
    {
        return 'worktypes';
    }

    public function onActions(PageActionsEvent $event): void
    {
        if ($this->isGranted('create_worktype')) {
            $event->addCreate($this->path('admin_worktype_create'));
        }

        $event->addQuickExport($this->path('worktype_export'));
    }
}
