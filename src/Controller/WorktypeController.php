<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Controller;

use App\Worktype\WorktypeService;
use App\Worktype\WorktypeStatisticService;
use App\Configuration\SystemConfiguration;
use App\Entity\Worktype;
use App\Entity\WorktypeRate;
use App\Entity\MetaTableTypeInterface;
use App\Entity\Project;
use App\Entity\Team;
use App\Event\WorktypeDetailControllerEvent;
use App\Event\WorktypeMetaDefinitionEvent;
use App\Event\WorktypeMetaDisplayEvent;
use App\Export\Spreadsheet\EntityWithMetaFieldsExporter;
use App\Export\Spreadsheet\Writer\BinaryFileResponseWriter;
use App\Export\Spreadsheet\Writer\XlsxWriter;
use App\Form\WorktypeEditForm;
use App\Form\WorktypeRateForm;
use App\Form\WorktypeTeamPermissionForm;
use App\Form\Toolbar\WorktypeToolbarForm;
use App\Form\Type\WorktypeType;
use App\Repository\WorktypeRateRepository;
use App\Repository\WorktypeRepository;
use App\Repository\Query\WorktypeQuery;
use App\Repository\TeamRepository;
use App\Utils\DataTable;
use App\Utils\PageSetup;
use Exception;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller used to manage worktypes.
 */
#[Route(path: '/admin/worktype')]
final class WorktypeController extends AbstractController
{
    public function __construct(private WorktypeRepository $repository, private SystemConfiguration $configuration, private EventDispatcherInterface $dispatcher, private WorktypeService $worktypeService)
    {
    }

    #[Route(path: '/', defaults: ['page' => 1], name: 'admin_worktype', methods: ['GET'])]
    #[Route(path: '/page/{page}', requirements: ['page' => '[1-9]\d*'], name: 'admin_worktype_paginated', methods: ['GET'])]
    #[IsGranted(new Expression("is_granted('listing', 'worktype')"))]
    public function indexAction(int $page, Request $request): Response
    {
        $query = new WorktypeQuery();
        $query->setCurrentUser($this->getUser());
        $query->setPage($page);

        $form = $this->getToolbarForm($query);
        if ($this->handleSearch($form, $request)) {
            return $this->redirectToRoute('admin_worktype');
        }

        $entries = $this->repository->getPagerfantaForQuery($query);
        $metaColumns = $this->findMetaColumns($query);

        $table = new DataTable('worktype_admin', $query);
        $table->setPagination($entries);
        $table->setSearchForm($form);
        $table->setPaginationRoute('admin_worktype_paginated');
        $table->setReloadEvents('chrotrack.worktypeUpdate chrotrack.worktypeDelete chrotrack.worktypeTeamUpdate');

        $table->addColumn('name', ['class' => 'alwaysVisible']);
        $table->addColumn('project', ['class' => 'd-none']);
        $table->addColumn('comment', ['class' => 'd-none', 'title' => 'description']);

        foreach ($metaColumns as $metaColumn) {
            $table->addColumn('mf_' . $metaColumn->getName(), ['title' => $metaColumn->getLabel(), 'class' => 'd-none', 'orderBy' => false, 'data' => $metaColumn]);
        }

        if ($this->isGranted('budget_money', 'worktype')) {
            $table->addColumn('budget', ['class' => 'd-none text-end w-min', 'title' => 'budget']);
        }

        if ($this->isGranted('budget_time', 'worktype')) {
            $table->addColumn('timeBudget', ['class' => 'd-none text-end w-min', 'title' => 'timeBudget']);
        }

        $table->addColumn('billable', ['class' => 'd-none text-center w-min', 'orderBy' => false]);
        $table->addColumn('team', ['class' => 'text-center w-min', 'orderBy' => false]);
        $table->addColumn('visible', ['class' => 'd-none text-center w-min']);
        $table->addColumn('actions', ['class' => 'actions']);

        $page = $this->createPageSetup();
        $page->setDataTable($table);
        $page->setActionName('worktypes');

        return $this->render('worktype/index.html.twig', [
            'page_setup' => $page,
            'dataTable' => $table,
            'metaColumns' => $metaColumns,
            'defaultCurrency' => $this->configuration->getCustomerDefaultCurrency(),
            'now' => $this->getDateTimeFactory()->createDateTime(),
        ]);
    }

    /**
     * @param WorktypeQuery $query
     * @return MetaTableTypeInterface[]
     */
    private function findMetaColumns(WorktypeQuery $query): array
    {
        $event = new WorktypeMetaDisplayEvent($query, WorktypeMetaDisplayEvent::WORKTYPE);
        $this->dispatcher->dispatch($event);

        return $event->getFields();
    }

    #[Route(path: '/{id}/details', name: 'worktype_details', methods: ['GET', 'POST'])]
    #[IsGranted('view', 'worktype')]
    public function detailsAction(Worktype $worktype, TeamRepository $teamRepository, WorktypeRateRepository $rateRepository, WorktypeStatisticService $statisticService): Response
    {
        $event = new WorktypeMetaDefinitionEvent($worktype);
        $this->dispatcher->dispatch($event);

        $stats = null;
        $rates = [];
        $teams = null;
        $defaultTeam = null;
        $now = $this->getDateTimeFactory()->createDateTime();

        if ($this->isGranted('edit', $worktype)) {
            if ($this->isGranted('create_team')) {
                $defaultTeam = $teamRepository->findOneBy(['name' => $worktype->getName()]);
            }
            $rates = $rateRepository->getRatesForWorktype($worktype);
        }

        if ($this->isGranted('budget', $worktype) || $this->isGranted('time', $worktype)) {
            $stats = $statisticService->getBudgetStatisticModel($worktype, $now);
        }

        if ($this->isGranted('permissions', $worktype) || $this->isGranted('details', $worktype) || $this->isGranted('view_team')) {
            $teams = $worktype->getTeams();
        }

        // additional boxes by plugins
        $event = new WorktypeDetailControllerEvent($worktype);
        $this->dispatcher->dispatch($event);
        $boxes = $event->getController();

        $page = $this->createPageSetup();
        $page->setActionName('worktype');
        $page->setActionView('worktype_details');
        $page->setActionPayload(['worktype' => $worktype]);

        return $this->render('worktype/details.html.twig', [
            'page_setup' => $page,
            'worktype' => $worktype,
            'stats' => $stats,
            'rates' => $rates,
            'team' => $defaultTeam,
            'teams' => $teams,
            'now' => $now,
            'boxes' => $boxes
        ]);
    }

    #[Route(path: '/{id}/rate/{rate}', name: 'admin_worktype_rate_edit', methods: ['GET', 'POST'])]
    #[IsGranted('edit', 'worktype')]
    public function editRateAction(Worktype $worktype, WorktypeRate $rate, Request $request, WorktypeRateRepository $repository): Response
    {
        return $this->rateFormAction($worktype, $rate, $request, $repository, $this->generateUrl('admin_worktype_rate_edit', ['id' => $worktype->getId(), 'rate' => $rate->getId()]));
    }

    #[Route(path: '/{id}/rate', name: 'admin_worktype_rate_add', methods: ['GET', 'POST'])]
    #[IsGranted('edit', 'worktype')]
    public function addRateAction(Worktype $worktype, Request $request, WorktypeRateRepository $repository): Response
    {
        $rate = new WorktypeRate();
        $rate->setWorktype($worktype);

        return $this->rateFormAction($worktype, $rate, $request, $repository, $this->generateUrl('admin_worktype_rate_add', ['id' => $worktype->getId()]));
    }

    private function rateFormAction(Worktype $worktype, WorktypeRate $rate, Request $request, WorktypeRateRepository $repository, string $formUrl): Response
    {
        $form = $this->createForm(WorktypeRateForm::class, $rate, [
            'action' => $formUrl,
            'method' => 'POST',
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $repository->saveRate($rate);
                $this->flashSuccess('action.update.success');

                return $this->redirectToRoute('worktype_details', ['id' => $worktype->getId()]);
            } catch (Exception $ex) {
                $this->flashUpdateException($ex);
            }
        }

        return $this->render('worktype/rates.html.twig', [
            'page_setup' => $this->createPageSetup(),
            'worktype' => $worktype,
            'form' => $form->createView()
        ]);
    }

    #[Route(path: '/create/{project}', name: 'admin_worktype_create_with_project', methods: ['GET', 'POST'])]
    #[IsGranted('create_worktype')]
    public function createWithProjectAction(Request $request, Project $project): Response
    {
        return $this->createWorktype($request, $project);
    }

    #[Route(path: '/create', name: 'admin_worktype_create', methods: ['GET', 'POST'])]
    #[IsGranted('create_worktype')]
    public function createAction(Request $request): Response
    {
        return $this->createWorktype($request, null);
    }

    private function createWorktype(Request $request, ?Project $project = null): Response
    {
        $worktype = $this->worktypeService->createNewWorktype($project);

        $event = new WorktypeMetaDefinitionEvent($worktype);
        $this->dispatcher->dispatch($event);

        $editForm = $this->createEditForm($worktype);
        $editForm->handleRequest($request);

        if ($editForm->isSubmitted() && $editForm->isValid()) {
            try {
                $this->worktypeService->saveNewWorktype($worktype);
                $this->flashSuccess('action.update.success');

                return $this->redirectToRouteAfterCreate('worktype_details', ['id' => $worktype->getId()]);
            } catch (Exception $ex) {
                $this->handleFormUpdateException($ex, $editForm);
            }
        }

        return $this->render('worktype/edit.html.twig', [
            'page_setup' => $this->createPageSetup(),
            'worktype' => $worktype,
            'form' => $editForm->createView()
        ]);
    }

    #[Route(path: '/{id}/permissions', name: 'admin_worktype_permissions', methods: ['GET', 'POST'])]
    #[IsGranted('permissions', 'worktype')]
    public function teamPermissionsAction(Worktype $worktype, Request $request): Response
    {
        $form = $this->createForm(WorktypeTeamPermissionForm::class, $worktype, [
            'action' => $this->generateUrl('admin_worktype_permissions', ['id' => $worktype->getId()]),
            'method' => 'POST',
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->worktypeService->updateWorktype($worktype);
                $this->flashSuccess('action.update.success');

                if ($this->isGranted('view', $worktype)) {
                    return $this->redirectToRoute('worktype_details', ['id' => $worktype->getId()]);
                }

                return $this->redirectToRoute('admin_worktype');
            } catch (Exception $ex) {
                $this->flashUpdateException($ex);
            }
        }

        return $this->render('worktype/permissions.html.twig', [
            'page_setup' => $this->createPageSetup(),
            'worktype' => $worktype,
            'form' => $form->createView()
        ]);
    }

    #[Route(path: '/{id}/create_team', name: 'worktype_team_create', methods: ['GET'])]
    #[IsGranted('create_team')]
    #[IsGranted('permissions', 'worktype')]
    public function createDefaultTeamAction(Worktype $worktype, TeamRepository $teamRepository): Response
    {
        $defaultTeam = $teamRepository->findOneBy(['name' => $worktype->getName()]);

        if (null === $defaultTeam) {
            $defaultTeam = new Team($worktype->getName());
        }

        $defaultTeam->addTeamlead($this->getUser());
        $defaultTeam->addWorktype($worktype);

        try {
            $teamRepository->saveTeam($defaultTeam);
        } catch (Exception $ex) {
            $this->flashUpdateException($ex);
        }

        return $this->redirectToRoute('worktype_details', ['id' => $worktype->getId()]);
    }

    #[Route(path: '/{id}/edit', name: 'admin_worktype_edit', methods: ['GET', 'POST'])]
    #[IsGranted('edit', 'worktype')]
    public function editAction(Worktype $worktype, Request $request): Response
    {
        $event = new WorktypeMetaDefinitionEvent($worktype);
        $this->dispatcher->dispatch($event);

        $editForm = $this->createEditForm($worktype);
        $editForm->handleRequest($request);

        if ($editForm->isSubmitted() && $editForm->isValid()) {
            try {
                $this->worktypeService->updateWorktype($worktype);
                $this->flashSuccess('action.update.success');

                if ($this->isGranted('view', $worktype)) {
                    return $this->redirectToRoute('worktype_details', ['id' => $worktype->getId()]);
                } else {
                    return new Response();
                }
            } catch (Exception $ex) {
                $this->flashUpdateException($ex);
            }
        }

        return $this->render('worktype/edit.html.twig', [
            'page_setup' => $this->createPageSetup(),
            'worktype' => $worktype,
            'form' => $editForm->createView()
        ]);
    }

    #[Route(path: '/{id}/delete', name: 'admin_worktype_delete', methods: ['GET', 'POST'])]
    #[IsGranted('delete', 'worktype')]
    public function deleteAction(Worktype $worktype, Request $request, WorktypeStatisticService $statisticService): Response
    {
        $stats = $statisticService->getWorktypeStatistics($worktype);

        $options = [
            'projects' => $worktype->getProject(),
            'query_builder_for_user' => true,
            'ignore_worktype' => $worktype,
            'required' => false,
        ];

        $deleteForm = $this->createFormBuilder(null, [
                'attr' => [
                    'data-form-event' => 'chrotrack.worktypeDelete',
                    'data-msg-success' => 'action.delete.success',
                    'data-msg-error' => 'action.delete.error',
                ]
            ])
            ->add('worktype', WorktypeType::class, $options)
            ->setAction($this->generateUrl('admin_worktype_delete', ['id' => $worktype->getId()]))
            ->setMethod('POST')
            ->getForm();

        $deleteForm->handleRequest($request);

        if ($deleteForm->isSubmitted() && $deleteForm->isValid()) {
            try {
                $this->repository->deleteWorktype($worktype, $deleteForm->get('worktype')->getData());
                $this->flashSuccess('action.delete.success');
            } catch (Exception $ex) {
                $this->flashDeleteException($ex);
            }

            return $this->redirectToRoute('admin_worktype');
        }

        return $this->render('worktype/delete.html.twig', [
            'page_setup' => $this->createPageSetup(),
            'worktype' => $worktype,
            'stats' => $stats,
            'form' => $deleteForm->createView(),
        ]);
    }

    #[Route(path: '/export', name: 'worktype_export', methods: ['GET'])]
    #[IsGranted(new Expression("is_granted('listing', 'worktype')"))]
    public function exportAction(Request $request, EntityWithMetaFieldsExporter $exporter): Response
    {
        $query = new WorktypeQuery();
        $query->setCurrentUser($this->getUser());

        $form = $this->getToolbarForm($query);
        $form->setData($query);
        $form->submit($request->query->all(), false);

        if (!$form->isValid()) {
            $query->resetByFormError($form->getErrors());
        }

        $entries = $this->repository->getWorktypesForQuery($query);

        $spreadsheet = $exporter->export(
            Worktype::class,
            $entries,
            new WorktypeMetaDisplayEvent($query, WorktypeMetaDisplayEvent::EXPORT)
        );
        $writer = new BinaryFileResponseWriter(new XlsxWriter(), 'chrotrack-worktypes');

        return $writer->getFileResponse($spreadsheet);
    }

    /**
     * @param WorktypeQuery $query
     * @return FormInterface<WorktypeQuery>
     */
    private function getToolbarForm(WorktypeQuery $query): FormInterface
    {
        return $this->createSearchForm(WorktypeToolbarForm::class, $query, [
            'action' => $this->generateUrl('admin_worktype', [
                'page' => $query->getPage(),
            ])
        ]);
    }

    /**
     * @param Worktype $worktype
     * @return FormInterface<WorktypeEditForm>
     */
    private function createEditForm(Worktype $worktype): FormInterface
    {
        $currency = $this->configuration->getCustomerDefaultCurrency();
        $url = $this->generateUrl('admin_worktype_create');

        if ($worktype->getId() !== null) {
            $url = $this->generateUrl('admin_worktype_edit', ['id' => $worktype->getId()]);
            if (null !== $worktype->getProject()) {
                $currency = $worktype->getProject()->getCustomer()->getCurrency();
            }
        }

        return $this->createForm(WorktypeEditForm::class, $worktype, [
            'action' => $url,
            'method' => 'POST',
            'currency' => $currency,
            'include_budget' => $this->isGranted('budget', $worktype),
            'include_time' => $this->isGranted('time', $worktype),
        ]);
    }

    private function createPageSetup(): PageSetup
    {
        $page = new PageSetup('worktypes');

        return $page;
    }
}
