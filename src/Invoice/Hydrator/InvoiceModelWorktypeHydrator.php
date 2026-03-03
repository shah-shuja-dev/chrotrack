<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Invoice\Hydrator;

use App\Worktype\WorktypeStatisticService;
use App\Entity\Worktype;
use App\Invoice\InvoiceModel;
use App\Invoice\InvoiceModelHydrator;

final class InvoiceModelWorktypeHydrator implements InvoiceModelHydrator
{
    use BudgetHydratorTrait;

    public function __construct(private WorktypeStatisticService $worktypeStatistic)
    {
    }

    public function hydrate(InvoiceModel $model): array
    {
        $worktypes = [];

        foreach ($model->getEntries() as $entry) {
            if ($entry->getWorktype() === null) {
                continue;
            }

            $key = 'A_' . $entry->getWorktype()->getId();
            if (!\array_key_exists($key, $worktypes)) {
                $worktypes[$key] = $entry->getWorktype();
            }
        }

        if (\count($worktypes) === 0) {
            return [];
        }

        $worktypes = array_values($worktypes);

        $values = [];
        $i = 0;

        foreach ($worktypes as $worktype) {
            $prefix = '';
            if ($i > 0) {
                $prefix = $i . '.';
            }
            $values = array_merge($values, $this->getValuesFromWorktype($model, $worktype, $prefix));
            $i++;
        }

        return $values;
    }

    private function getValuesFromWorktype(InvoiceModel $model, Worktype $worktype, string $prefix): array
    {
        $prefix = 'worktype.' . $prefix;

        $values = [
            $prefix . 'id' => $worktype->getId(),
            $prefix . 'name' => $worktype->getName() ?? '',
            $prefix . 'comment' => $worktype->getComment() ?? '',
        ];

        if ($model->getQuery()?->getEnd() !== null) {
            $statistic = $this->worktypeStatistic->getBudgetStatisticModel($worktype, $model->getQuery()->getEnd());

            $values = array_merge($values, $this->getBudgetValues($prefix, $statistic, $model));
        }

        foreach ($worktype->getMetaFields() as $metaField) {
            $values = array_merge($values, [
                $prefix . 'meta.' . $metaField->getName() => $metaField->getValue(),
            ]);
        }

        return $values;
    }
}
