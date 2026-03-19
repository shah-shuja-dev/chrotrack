<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\API;

use App\Entity\Worktype;
use App\Entity\WorktypeRate;
use App\Entity\User;
use App\Event\WorktypeMetaDefinitionEvent;
use App\Form\API\WorktypeApiEditForm;
use App\Form\API\WorktypeRateApiForm;
use App\Repository\WorktypeRateRepository;
use App\Repository\WorktypeRepository;
use App\Repository\ProjectRepository;
use App\Repository\Query\WorktypeQuery;
use App\Utils\SearchTerm;
use FOS\RestBundle\Controller\Annotations as Rest;
use FOS\RestBundle\Request\ParamFetcherInterface;
use FOS\RestBundle\View\View;
use FOS\RestBundle\View\ViewHandlerInterface;
use Nelmio\ApiDocBundle\Annotation\Security as ApiSecurity;
use OpenApi\Attributes as OA;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/worktypes')]
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
#[OA\Tag(name: 'Worktype')]
final class WorktypeController extends BaseApiController
{
    public const GROUPS_ENTITY = ['Default', 'Entity', 'Worktype', 'Worktype_Entity'];
    public const GROUPS_FORM = ['Default', 'Entity', 'Worktype'];
    public const GROUPS_COLLECTION = ['Default', 'Collection', 'Worktype'];
    public const GROUPS_RATE = ['Default', 'Entity', 'Worktype_Rate'];

    public function __construct(
        private ViewHandlerInterface $viewHandler,
        private WorktypeRepository $repository,
        private EventDispatcherInterface $dispatcher,
        private WorktypeRateRepository $worktypeRateRepository
    ) {
    }

    /**
     * Returns a collection of worktypes (which are visible to the user)
     */
    #[OA\Response(response: 200, description: 'Returns a collection of worktypes', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/WorktypeCollection')))]
    #[Rest\Get(path: '', name: 'get_worktypes')]
    #[ApiSecurity(name: 'apiUser')]
    #[ApiSecurity(name: 'apiToken')]
    #[Rest\QueryParam(name: 'project', requirements: '\d+', strict: true, nullable: true, description: 'Project ID to filter worktypes')]
    #[Rest\QueryParam(name: 'projects', map: true, requirements: '\d+', strict: true, nullable: true, default: [], description: 'List of project IDs to filter worktypes, e.g.: projects[]=1&projects[]=2')]
    #[Rest\QueryParam(name: 'visible', requirements: '1|2|3', default: 1, strict: true, nullable: true, description: 'Visibility status to filter worktypes: 1=visible, 2=hidden, 3=all')]
    #[Rest\QueryParam(name: 'globals', strict: true, nullable: true, description: 'Use if you want to fetch only global worktypes. Allowed values: true (default: false)')]
    #[Rest\QueryParam(name: 'orderBy', requirements: 'id|name|project', strict: true, nullable: true, description: 'The field by which results will be ordered. Allowed values: id, name, project (default: name)')]
    #[Rest\QueryParam(name: 'order', requirements: 'ASC|DESC', strict: true, nullable: true, description: 'The result order. Allowed values: ASC, DESC (default: ASC)')]
    #[Rest\QueryParam(name: 'term', description: 'Free search term')]
    public function cgetAction(ParamFetcherInterface $paramFetcher, ProjectRepository $projectRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $query = new WorktypeQuery();
        $query->setCurrentUser($user);

        $order = $paramFetcher->get('order');
        if (\is_string($order) && $order !== '') {
            $query->setOrder($order);
        }

        $orderBy = $paramFetcher->get('orderBy');
        if (\is_string($orderBy) && $orderBy !== '') {
            $query->setOrderBy($orderBy);
        }

        if (null !== $paramFetcher->get('globals')) {
            $query->setGlobalsOnly(true);
        }

        /** @var array<int> $projects */
        $projects = $paramFetcher->get('projects');
        $project = $paramFetcher->get('project');
        if (\is_string($project) && $project !== '') {
            $projects[] = $project;
        }

        foreach (array_unique($projects) as $projectId) {
            $project = $projectRepository->find($projectId);
            if ($project === null) {
                throw $this->createNotFoundException('Unknown project: ' . $projectId);
            }
            $query->addProject($project);
        }

        $visible = $paramFetcher->get('visible');
        if (\is_string($visible) && $visible !== '') {
            $query->setVisibility((int) $visible);
        }

        $term = $paramFetcher->get('term');
        if (\is_string($term) && $term !== '') {
            $query->setSearchTerm(new SearchTerm($term));
        }

        $data = $this->repository->getWorktypesForQuery($query);
        $view = new View($data, 200);
        $view->getContext()->setGroups(self::GROUPS_COLLECTION);

        return $this->viewHandler->handle($view);
    }

    /**
     * Returns one worktype
     */
    #[OA\Response(response: 200, description: 'Returns one worktype entity', content: new OA\JsonContent(ref: '#/components/schemas/WorktypeEntity'))]
    #[OA\Parameter(name: 'id', in: 'path', description: 'Worktype ID to fetch', required: true)]
    #[Rest\Get(path: '/{id}', name: 'get_worktype', requirements: ['id' => '\d+'])]
    #[ApiSecurity(name: 'apiUser')]
    #[ApiSecurity(name: 'apiToken')]
    public function getAction(Worktype $worktype): Response
    {
        $view = new View($worktype, 200);
        $view->getContext()->setGroups(self::GROUPS_ENTITY);

        return $this->viewHandler->handle($view);
    }

    /**
     * Creates a new worktype
     */
    #[OA\Post(description: 'Creates a new worktype and returns it afterwards', responses: [new OA\Response(response: 200, description: 'Returns the new created worktype', content: new OA\JsonContent(ref: '#/components/schemas/WorktypeEntity'))])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/WorktypeEditForm'))]
    #[Rest\Post(path: '', name: 'post_worktype')]
    #[ApiSecurity(name: 'apiUser')]
    #[ApiSecurity(name: 'apiToken')]
    public function postAction(Request $request): Response
    {
        if (!$this->isGranted('create_worktype')) {
            throw $this->createAccessDeniedException('User cannot create worktypes');
        }

        $worktype = new Worktype();

        $event = new WorktypeMetaDefinitionEvent($worktype);
        $this->dispatcher->dispatch($event);

        $form = $this->createForm(WorktypeApiEditForm::class, $worktype, [
            'include_budget' => $this->isGranted('budget', $worktype),
            'include_time' => $this->isGranted('time', $worktype),
        ]);

        $form->submit($request->request->all());

        if ($form->isValid()) {
            $this->repository->saveWorktype($worktype);

            $view = new View($worktype, 200);
            $view->getContext()->setGroups(self::GROUPS_ENTITY);

            return $this->viewHandler->handle($view);
        }

        $view = new View($form);
        $view->getContext()->setGroups(self::GROUPS_FORM);

        return $this->viewHandler->handle($view);
    }

    /**
     * Update an existing worktype
     */
    #[IsGranted('edit', 'worktype')]
    #[OA\Patch(description: 'Update an existing worktype, you can pass all or just a subset of all attributes', responses: [new OA\Response(response: 200, description: 'Returns the updated worktype', content: new OA\JsonContent(ref: '#/components/schemas/WorktypeEntity'))])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/WorktypeEditForm'))]
    #[OA\Parameter(name: 'id', in: 'path', description: 'Worktype ID to update', required: true)]
    #[Rest\Patch(path: '/{id}', name: 'patch_worktype', requirements: ['id' => '\d+'])]
    #[ApiSecurity(name: 'apiUser')]
    #[ApiSecurity(name: 'apiToken')]
    public function patchAction(Request $request, Worktype $worktype): Response
    {
        $event = new WorktypeMetaDefinitionEvent($worktype);
        $this->dispatcher->dispatch($event);

        $form = $this->createForm(WorktypeApiEditForm::class, $worktype, [
            'include_budget' => $this->isGranted('budget', $worktype),
            'include_time' => $this->isGranted('time', $worktype),
        ]);

        $form->setData($worktype);
        $form->submit($request->request->all(), false);

        if (false === $form->isValid()) {
            $view = new View($form, Response::HTTP_OK);
            $view->getContext()->setGroups(self::GROUPS_FORM);

            return $this->viewHandler->handle($view);
        }

        $this->repository->saveWorktype($worktype);

        $view = new View($worktype, Response::HTTP_OK);
        $view->getContext()->setGroups(self::GROUPS_ENTITY);

        return $this->viewHandler->handle($view);
    }

    /**
     * Sets the value of a meta-field for an existing worktype
     */
    #[IsGranted('edit', 'worktype')]
    #[OA\Response(response: 200, description: 'Sets the value of an existing/configured meta-field. You cannot create unknown meta-fields, if the given name is not a configured meta-field, this will return an exception.', content: new OA\JsonContent(ref: '#/components/schemas/WorktypeEntity'))]
    #[OA\Parameter(name: 'id', in: 'path', description: 'Worktype record ID to set the meta-field value for', required: true)]
    #[Rest\Patch(path: '/{id}/meta', requirements: ['id' => '\d+'])]
    #[ApiSecurity(name: 'apiUser')]
    #[ApiSecurity(name: 'apiToken')]
    #[Rest\RequestParam(name: 'name', strict: true, nullable: false, description: 'The meta-field name')]
    #[Rest\RequestParam(name: 'value', strict: true, nullable: false, description: 'The meta-field value')]
    public function metaAction(Worktype $worktype, ParamFetcherInterface $paramFetcher): Response
    {
        $event = new WorktypeMetaDefinitionEvent($worktype);
        $this->dispatcher->dispatch($event);

        $name = $paramFetcher->get('name');
        $value = $paramFetcher->get('value');

        if (null === ($meta = $worktype->getMetaField($name))) {
            throw $this->createNotFoundException('Unknown meta-field requested');
        }

        $meta->setValue($value);

        $this->repository->saveWorktype($worktype);

        $view = new View($worktype, 200);
        $view->getContext()->setGroups(self::GROUPS_ENTITY);

        return $this->viewHandler->handle($view);
    }

    /**
     * Returns a collection of all rates for one worktype
     */
    #[IsGranted('edit', 'worktype')]
    #[OA\Response(response: 200, description: 'Returns a collection of worktype rate entities', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/WorktypeRate')))]
    #[OA\Parameter(name: 'id', in: 'path', description: 'The worktype whose rates will be returned', required: true)]
    #[Rest\Get(path: '/{id}/rates', name: 'get_worktype_rates', requirements: ['id' => '\d+'])]
    #[ApiSecurity(name: 'apiUser')]
    #[ApiSecurity(name: 'apiToken')]
    public function getRatesAction(Worktype $worktype): Response
    {
        $rates = $this->worktypeRateRepository->getRatesForWorktype($worktype);

        $view = new View($rates, 200);
        $view->getContext()->setGroups(self::GROUPS_RATE);

        return $this->viewHandler->handle($view);
    }

    /**
     * Deletes one rate for an worktype
     */
    #[IsGranted('edit', 'worktype')]
    #[OA\Delete(responses: [new OA\Response(response: 204, description: 'Returns no content: 204 on successful delete')])]
    #[OA\Parameter(name: 'id', in: 'path', description: 'The worktype whose rate will be removed', required: true)]
    #[OA\Parameter(name: 'rateId', in: 'path', description: 'The rate to remove', required: true)]
    #[ApiSecurity(name: 'apiUser')]
    #[ApiSecurity(name: 'apiToken')]
    #[Rest\Delete(path: '/{id}/rates/{rateId}', name: 'delete_worktype_rate', requirements: ['id' => '\d+', 'rateId' => '\d+'])]
    public function deleteRateAction(Worktype $worktype, #[MapEntity(mapping: ['rateId' => 'id'])] WorktypeRate $rate): Response
    {
        if ($rate->getWorktype() !== $worktype) {
            throw $this->createNotFoundException();
        }

        $this->worktypeRateRepository->deleteRate($rate);

        $view = new View(null, Response::HTTP_NO_CONTENT);

        return $this->viewHandler->handle($view);
    }

    /**
     * Adds a new rate to an worktype
     */
    #[IsGranted('edit', 'worktype')]
    #[OA\Post(responses: [new OA\Response(response: 200, description: 'Returns the new created rate', content: new OA\JsonContent(ref: '#/components/schemas/WorktypeRate'))])]
    #[OA\Parameter(name: 'id', in: 'path', description: 'The worktype to add the rate for', required: true)]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/WorktypeRateForm'))]
    #[Rest\Post(path: '/{id}/rates', name: 'post_worktype_rate', requirements: ['id' => '\d+'])]
    #[ApiSecurity(name: 'apiUser')]
    #[ApiSecurity(name: 'apiToken')]
    public function postRateAction(Worktype $worktype, Request $request): Response
    {
        $rate = new WorktypeRate();
        $rate->setWorktype($worktype);

        $form = $this->createForm(WorktypeRateApiForm::class, $rate, [
            'method' => 'POST',
        ]);

        $form->setData($rate);
        $form->submit($request->request->all(), false);

        if (false === $form->isValid()) {
            $view = new View($form, Response::HTTP_OK);
            $view->getContext()->setGroups(self::GROUPS_RATE);

            return $this->viewHandler->handle($view);
        }

        $this->worktypeRateRepository->saveRate($rate);

        $view = new View($rate, Response::HTTP_OK);
        $view->getContext()->setGroups(self::GROUPS_RATE);

        return $this->viewHandler->handle($view);
    }
}
