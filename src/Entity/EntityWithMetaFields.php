<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Entity;

use Doctrine\Common\Collections\Collection;

interface EntityWithMetaFields
{
    /**
     * @return Collection|MetaTableTypeInterface[]
     */
    public function getMetaFields(): Collection;

    public function getMetaField(string $name): ?MetaTableTypeInterface;

    public function setMetaField(MetaTableTypeInterface $meta): EntityWithMetaFields;
}
