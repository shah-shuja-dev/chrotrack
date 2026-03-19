<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Event;

use App\Repository\Query\WorktypeQuery;

/**
 * Dynamically find possible meta fields for a worktype query.
 *
 * @method WorktypeQuery getQuery()
 */
final class WorktypeMetaDisplayEvent extends AbstractMetaDisplayEvent
{
    public const EXPORT = 'export';
    public const WORKTYPE = 'worktype';

    public function __construct(WorktypeQuery $query, string $location)
    {
        parent::__construct($query, $location);
    }
}
