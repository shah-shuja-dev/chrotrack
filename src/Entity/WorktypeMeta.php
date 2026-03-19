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
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'chrotrack_worktypes_meta')]
#[ORM\UniqueConstraint(columns: ['worktype_id', 'name'])]
#[ORM\Entity]
#[ORM\ChangeTrackingPolicy('DEFERRED_EXPLICIT')]
#[Serializer\ExclusionPolicy('all')]
class WorktypeMeta implements MetaTableTypeInterface
{
    use MetaTableTypeTrait;

    #[ORM\ManyToOne(targetEntity: 'App\Entity\Worktype', inversedBy: 'meta')]
    #[ORM\JoinColumn(onDelete: 'CASCADE', nullable: false)]
    #[Assert\NotNull]
    private ?Worktype $worktype = null;

    public function setEntity(EntityWithMetaFields $entity): MetaTableTypeInterface
    {
        if (!($entity instanceof Worktype)) {
            throw new \InvalidArgumentException(
                sprintf('Expected instanceof Worktype, received "%s"', \get_class($entity))
            );
        }
        $this->worktype = $entity;

        return $this;
    }

    /**
     * @return Worktype|null
     */
    public function getEntity(): ?EntityWithMetaFields
    {
        return $this->worktype;
    }
}
