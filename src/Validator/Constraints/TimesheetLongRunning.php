<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Validator\Constraints;

final class TimesheetLongRunning extends TimesheetConstraint
{
    public const LONG_RUNNING = 'chrotrack-timesheet-long-running-01';
    public const MAXIMUM = 'chrotrack-timesheet-long-running-02';

    protected const ERROR_NAMES = [
        self::LONG_RUNNING => 'TIMESHEET_LONG_RUNNING',
        self::MAXIMUM => 'MAXIMUM',
    ];

    public string $message = 'Maximum duration of {{ value }} hours exceeded.';
    public string $maximumMessage = 'Maximum duration exceeded.';

    public function getTargets(): string|array
    {
        return self::CLASS_CONSTRAINT;
    }
}
