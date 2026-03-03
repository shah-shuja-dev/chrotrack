<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Invoice\Calculator;

use App\Entity\ExportableItem;
use App\Invoice\CalculatorInterface;
use App\Invoice\InvoiceItem;

/**
 * A calculator that sums up the invoice item records by worktype and user.
 */
final class WorktypeUserInvoiceCalculator extends AbstractSumInvoiceCalculator implements CalculatorInterface
{
    public function getIdentifiers(ExportableItem $invoiceItem): array
    {
        if ($invoiceItem->getUser()?->getId() === null) {
            throw new \Exception('Cannot handle un-persisted users');
        }

        return [
            $invoiceItem->getWorktype()?->getId(),
            $invoiceItem->getUser()->getId()
        ];
    }

    protected function mergeSumInvoiceItem(InvoiceItem $invoiceItem, ExportableItem $entry): void
    {
        if (null === $entry->getWorktype()) {
            return;
        }

        if ($entry->getWorktype()->getInvoiceText() !== null) {
            $invoiceItem->setDescription($entry->getWorktype()->getInvoiceText());
        } else {
            $invoiceItem->setDescription($entry->getWorktype()->getName());
        }
    }

    public function getId(): string
    {
        return 'worktype_user';
    }
}
