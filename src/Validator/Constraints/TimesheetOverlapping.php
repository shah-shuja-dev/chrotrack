<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Validator\Constraints;

final class TimesheetOverlapping extends TimesheetConstraint
{
    public const RECORD_OVERLAPPING = 'chrotrack-timesheet-overlapping-01';

    protected const ERROR_NAMES = [
        self::RECORD_OVERLAPPING => 'You already have an entry for this time.',
    ];

    public string $message = 'You already have an entry for this time.';

    public function getTargets(): string|array
    {
        return self::CLASS_CONSTRAINT;
    }
}
