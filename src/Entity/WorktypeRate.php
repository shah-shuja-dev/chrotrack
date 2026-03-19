<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use JMS\Serializer\Annotation as Serializer;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'chrotrack_worktypes_rates')]
#[ORM\UniqueConstraint(columns: ['user_id', 'worktype_id'])]
#[ORM\Entity(repositoryClass: 'App\Repository\WorktypeRateRepository')]
#[ORM\ChangeTrackingPolicy('DEFERRED_EXPLICIT')]
#[UniqueEntity(['user', 'worktype'], ignoreNull: false)]
#[Serializer\ExclusionPolicy('all')]
class WorktypeRate implements RateInterface
{
    use Rate;

    #[ORM\ManyToOne(targetEntity: 'App\Entity\Worktype')]
    #[ORM\JoinColumn(onDelete: 'CASCADE', nullable: false)]
    #[Assert\NotNull]
    private ?Worktype $worktype = null;

    public function setWorktype(?Worktype $worktype): WorktypeRate
    {
        $this->worktype = $worktype;

        return $this;
    }

    public function getWorktype(): ?Worktype
    {
        return $this->worktype;
    }

    public function getScore(): int
    {
        return 5;
    }
}
