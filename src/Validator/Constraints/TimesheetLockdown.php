<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Validator\Constraints;

final class TimesheetLockdown extends TimesheetConstraint
{
    public const PERIOD_LOCKED = 'chrotrack-timesheet-lockdown-01';

    protected const ERROR_NAMES = [
        self::PERIOD_LOCKED => 'This period is locked, please choose a later date.',
    ];

    public string $message = 'This period is locked, please choose a later date.';
    /**
     * @var \DateTime|string|null
     */
    public \DateTime|string|null $now;

    public function getTargets(): string|array
    {
        return self::CLASS_CONSTRAINT;
    }
}
