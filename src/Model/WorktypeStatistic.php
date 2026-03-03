<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Model;

use App\Entity\Worktype;
use App\Model\Statistic\BudgetStatistic;

class WorktypeStatistic extends BudgetStatistic implements \JsonSerializable
{
    /**
     * @var Worktype
     */
    private $worktype;

    public function getWorktype(): ?Worktype
    {
        return $this->worktype;
    }

    public function setWorktype(Worktype $worktype): void
    {
        $this->worktype = $worktype;
    }

    /**
     * Added for simpler re-use in frontend (charts).
     *
     * @return string|null
     */
    public function getColor(): ?string
    {
        if ($this->worktype === null) {
            return null;
        }

        return $this->worktype->getColor();
    }

    /**
     * Added for simpler re-use in frontend (charts).
     *
     * @return string|null
     */
    public function getName(): ?string
    {
        if ($this->worktype === null) {
            return null;
        }

        return $this->worktype->getName();
    }

    public function jsonSerialize(): mixed
    {
        return array_merge(parent::jsonSerialize(), [
            'name' => $this->getName(),
            'color' => $this->getColor(),
        ]);
    }
}
