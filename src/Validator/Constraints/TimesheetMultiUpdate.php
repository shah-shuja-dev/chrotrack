<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class TimesheetMultiUpdate extends Constraint
{
    public const MISSING_WORKTYPE_ERROR = 'ts-multi-update-84';
    public const MISSING_PROJECT_ERROR = 'ts-multi-update-85';
    public const WORKTYPE_PROJECT_MISMATCH_ERROR = 'ts-multi-update-86';
    public const DISABLED_WORKTYPE_ERROR = 'ts-multi-update-87';
    public const DISABLED_PROJECT_ERROR = 'ts-multi-update-88';
    public const DISABLED_CUSTOMER_ERROR = 'ts-multi-update-89';
    public const HOURLY_RATE_FIXED_RATE = 'ts-multi-update-90';

    protected const ERROR_NAMES = [
        self::MISSING_WORKTYPE_ERROR => 'You need to choose an worktype, if the project should be changed.',
        self::MISSING_PROJECT_ERROR => 'A project needs to be selected.',
        self::WORKTYPE_PROJECT_MISMATCH_ERROR => 'Project mismatch: chosen project does not match the worktype project.',
        self::DISABLED_WORKTYPE_ERROR => 'Cannot start a disabled worktype.',
        self::DISABLED_PROJECT_ERROR => 'Cannot start a disabled project.',
        self::DISABLED_CUSTOMER_ERROR => 'Cannot start a disabled customer.',
        self::HOURLY_RATE_FIXED_RATE => 'Cannot set hourly rate and fixed rate at the same time.',
    ];

    public string $message = 'This form has invalid settings.';

    public function getTargets(): string|array
    {
        return self::CLASS_CONSTRAINT;
    }
}
