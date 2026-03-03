<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Repository\Loader;

use App\Entity\Worktype;
use App\Entity\Customer;
use App\Entity\Project;
use App\Entity\Team;
use Doctrine\ORM\EntityManagerInterface;

final class WorktypeLoader implements LoaderInterface
{
    public function __construct(private EntityManagerInterface $entityManager, private bool $fullyHydrated = false)
    {
    }

    /**
     * @param array<int|Worktype> $results
     */
    public function loadResults(array $results): void
    {
        if (empty($results)) {
            return;
        }

        $ids = array_map(function ($worktype) {
            if ($worktype instanceof Worktype) {
                // make sure that this potential doctrine proxy is initialized and filled with all data
                $worktype->getName();

                return $worktype->getId();
            }

            return $worktype;
        }, $results);

        $em = $this->entityManager;

        $qb = $em->createQueryBuilder();
        /** @var Worktype[] $worktypes */
        $worktypes = $qb->select('PARTIAL a.{id}', 'project')
            ->from(Worktype::class, 'a')
            ->leftJoin('a.project', 'project')
            ->andWhere($qb->expr()->isNotNull('a.project'))
            ->andWhere($qb->expr()->in('a.id', $ids))
            ->getQuery()
            ->execute();

        $qb = $em->createQueryBuilder();
        $qb->select('PARTIAL a.{id}', 'meta')
            ->from(Worktype::class, 'a')
            ->leftJoin('a.meta', 'meta')
            ->andWhere($qb->expr()->in('a.id', $ids))
            ->getQuery()
            ->execute();

        // global worktypes don't have projects
        if (!empty($worktypes)) {
            $projectIds = array_unique(array_map(function (Worktype $worktype) {
                if (null === $worktype->getProject()) {
                    return null;
                }

                return $worktype->getProject()->getId();
            }, $worktypes));

            $qb = $em->createQueryBuilder();
            $qb->select('PARTIAL project.{id}', 'customer')
                ->from(Project::class, 'project')
                ->leftJoin('project.customer', 'customer')
                ->andWhere($qb->expr()->in('project.id', $projectIds))
                ->getQuery()
                ->execute();

            $customerIds = array_unique(array_map(function (Worktype $worktype) {
                if (null === $worktype->getProject()) {
                    return null;
                }

                return $worktype->getProject()->getCustomer()->getId();
            }, $worktypes));

            $qb = $em->createQueryBuilder();
            $qb->select('PARTIAL project.{id}', 'teams')
                ->from(Project::class, 'project')
                ->leftJoin('project.teams', 'teams')
                ->andWhere($qb->expr()->in('project.id', $projectIds))
                ->getQuery()
                ->execute();

            $qb = $em->createQueryBuilder();
            $qb->select('PARTIAL customer.{id}', 'teams')
                ->from(Customer::class, 'customer')
                ->leftJoin('customer.teams', 'teams')
                ->andWhere($qb->expr()->in('customer.id', $customerIds))
                ->getQuery()
                ->execute();
        }

        $qb = $em->createQueryBuilder();
        $qb->select('PARTIAL a.{id}', 'teams')
            ->from(Worktype::class, 'a')
            ->leftJoin('a.teams', 'teams')
            ->andWhere($qb->expr()->in('a.id', $ids))
            ->getQuery()
            ->execute();

        // do not load team members or leads by default, because they will only be used on detail pages
        // and there is no benefit in adding multiple queries for most requests when they are only needed in one place
        if ($this->fullyHydrated) {
            $teamIds = [];
            foreach ($worktypes as $worktype) {
                foreach ($worktype->getTeams() as $team) {
                    $teamIds[] = $team->getId();
                }
            }
            $teamIds = array_unique($teamIds);

            if (\count($teamIds) > 0) {
                $qb = $em->createQueryBuilder();
                $qb->select('PARTIAL team.{id}', 'members', 'user')
                    ->from(Team::class, 'team')
                    ->leftJoin('team.members', 'members')
                    ->leftJoin('members.user', 'user')
                    ->andWhere($qb->expr()->in('team.id', $teamIds))
                    ->getQuery()
                    ->execute();
            }
        }
    }
}
