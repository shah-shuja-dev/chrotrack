<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Model;

use App\Entity\Worktype;

/**
 * Object used to unify the access to budget data in charts.
 *
 * @internal do not use in plugins, no BC promise given!
 * @method Worktype getEntity()
 */
class WorktypeBudgetStatisticModel extends BudgetStatisticModel
{
    public function __construct(Worktype $worktype)
    {
        parent::__construct($worktype);
    }

    public function getWorktype(): Worktype
    {
        return $this->getEntity();
    }
}
