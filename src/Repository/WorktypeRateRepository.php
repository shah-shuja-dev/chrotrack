<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Repository;

use App\Entity\Worktype;
use App\Entity\WorktypeRate;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<WorktypeRate>
 */
class WorktypeRateRepository extends EntityRepository
{
    public function saveRate(WorktypeRate $rate): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->persist($rate);
        $entityManager->flush();
    }

    public function deleteRate(WorktypeRate $rate): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->remove($rate);
        $entityManager->flush();
    }

    /**
     * @param Worktype $worktype
     * @return WorktypeRate[]
     */
    public function getRatesForWorktype(Worktype $worktype): array
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb->select('r, u, a')
            ->from(WorktypeRate::class, 'r')
            ->leftJoin('r.user', 'u')
            ->leftJoin('r.worktype', 'a')
            ->andWhere(
                $qb->expr()->eq('r.worktype', ':worktype')
            )
            ->addOrderBy('u.alias')
            ->setParameter('worktype', $worktype)
        ;

        return $qb->getQuery()->getResult();
    }
}
