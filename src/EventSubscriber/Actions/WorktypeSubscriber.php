<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\EventSubscriber\Actions;

use App\Entity\Worktype;
use App\Event\PageActionsEvent;

final class WorktypeSubscriber extends AbstractActionsSubscriber
{
    public static function getActionName(): string
    {
        return 'worktype';
    }

    public function onActions(PageActionsEvent $event): void
    {
        $payload = $event->getPayload();

        /** @var Worktype $worktype */
        $worktype = $payload['worktype'];

        if ($worktype->getId() === null) {
            return;
        }

        if (!$event->isView('worktype_details') && $this->isGranted('view', $worktype)) {
            $event->addAction('details', ['title' => 'details', 'translation_domain' => 'actions', 'url' => $this->path('worktype_details', ['id' => $worktype->getId()])]);
        }

        if ($this->isGranted('edit', $worktype)) {
            $event->addEdit($this->path('admin_worktype_edit', ['id' => $worktype->getId()]), !$event->isView('edit'));
        }

        if ($this->isGranted('permissions', $worktype)) {
            $class = $event->isView('permissions') ? '' : 'modal-ajax-form';
            $event->addAction('permissions', ['title' => 'permissions', 'translation_domain' => 'actions', 'url' => $this->path('admin_worktype_permissions', ['id' => $worktype->getId()]), 'class' => $class]);
        }

        if ($event->countActions() > 0) {
            $event->addDivider();
        }

        if ($this->isGranted('view_other_timesheet')) {
            $parameters = ['worktypes[]' => $worktype->getId()];
            if (!$worktype->isGlobal()) {
                $parameters['customers[]'] = $worktype->getProject()->getCustomer()->getId();
                $parameters['projects[]'] = $worktype->getProject()->getId();
            }
            $event->addActionToSubmenu('filter', 'timesheet', ['title' => 'timesheet.filter', 'translation_domain' => 'actions', 'url' => $this->path('admin_timesheet', $parameters)]);
        }

        if ($event->hasSubmenu('filter')) {
            $event->addDivider();
        }

        if ($worktype->isVisible() && $this->isGranted('create_other_timesheet')) {
            $parameters = ['worktype' => $worktype->getId()];
            if (!$worktype->isGlobal()) {
                $parameters['project'] = $worktype->getProject()->getId();
            }
            $event->addAction('create-timesheet', ['title' => 'create-timesheet', 'translation_domain' => 'actions', 'icon' => 'start', 'url' => $this->path('admin_timesheet_create', $parameters), 'class' => 'modal-ajax-form']);
        }

        if (($event->isIndexView() || $event->isView('project_details')) && $this->isGranted('delete', $worktype)) {
            $event->addDelete($this->path('admin_worktype_delete', ['id' => $worktype->getId()]));
        }
    }
}
