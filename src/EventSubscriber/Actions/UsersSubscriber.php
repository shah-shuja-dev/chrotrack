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

final class UsersSubscriber extends AbstractActionsSubscriber
{
    public static function getActionName(): string
    {
        return 'users';
    }

    public function onActions(PageActionsEvent $event): void
    {
        if ($this->isGranted('create_user')) {
            $event->addCreate($this->path('admin_user_create'), true);
        }

        $event->addQuickExport($this->path('user_export'));

        if ($this->isGranted('report:other')) {
        }
    }
}
