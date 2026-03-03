<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Timesheet\Calculator;

use App\Entity\Worktype;
use App\Entity\Customer;
use App\Entity\Project;
use App\Entity\Timesheet;
use App\Timesheet\Calculator\BillableCalculator;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\Timesheet\Calculator\BillableCalculator
 */
class BillableCalculatorTest extends TestCase
{
    /**
     * @dataProvider getTestData
     */
    public function testCalculate(bool $billable, string $mode, bool $expected, ?Customer $customer, ?Project $project, ?Worktype $worktype)
    {
        $sut = new BillableCalculator();

        $timesheet = new Timesheet();
        if ($project !== null) {
            $project = clone $project;
            if ($customer !== null) {
                $customer = clone $customer;
                $project->setCustomer($customer);
            }
            $timesheet->setProject($project);
        }
        if ($worktype !== null) {
            $timesheet->setWorktype(clone $worktype);
        }
        $timesheet->setBillable($billable);
        $timesheet->setBillableMode($mode);
        $sut->calculate($timesheet, []);
        self::assertEquals($mode, $timesheet->getBillableMode());
        self::assertEquals($expected, $timesheet->isBillable());
    }

    public function getTestData()
    {
        $customerYes = new Customer('foo');
        $customerYes->setBillable(true);

        $customerNo = new Customer('foo');
        $customerNo->setBillable(false);

        $projectYes = new Project();
        $projectYes->setBillable(true);

        $projectNo = new Project();
        $projectNo->setBillable(false);

        $worktypeYes = new Worktype();
        $worktypeYes->setBillable(true);

        $worktypeNo = new Worktype();
        $worktypeNo->setBillable(false);

        return [
            0 => [true,  Timesheet::BILLABLE_DEFAULT,    true,   null, null, null],
            1 => [false, Timesheet::BILLABLE_DEFAULT,    false,  null, null, null],
            2 => [true,  Timesheet::BILLABLE_NO,         false,  null, null, null],
            3 => [false, Timesheet::BILLABLE_NO,         false,  null, null, null],
            4 => [true,  Timesheet::BILLABLE_YES,        true,   null, null, null],
            5 => [false, Timesheet::BILLABLE_YES,        true,   null, null, null],
            6 => [true,  Timesheet::BILLABLE_AUTOMATIC,  true,   null, null, null],
            7 => [false, Timesheet::BILLABLE_AUTOMATIC,  true,   null, null, null],
            8 => [true,  Timesheet::BILLABLE_DEFAULT,    true,   $customerYes, $projectYes, $worktypeYes],
            9 => [false, Timesheet::BILLABLE_DEFAULT,    false,  $customerYes, $projectYes, $worktypeYes],
            10 => [true,  Timesheet::BILLABLE_NO,         false,  $customerYes, $projectYes, $worktypeYes],
            11 => [false, Timesheet::BILLABLE_NO,         false,  $customerYes, $projectYes, $worktypeYes],
            12 => [true,  Timesheet::BILLABLE_YES,        true,   $customerYes, $projectYes, $worktypeYes],
            13 => [false, Timesheet::BILLABLE_YES,        true,   $customerYes, $projectYes, $worktypeYes],
            14 => [true,  Timesheet::BILLABLE_AUTOMATIC,  true,   $customerYes, $projectYes, $worktypeYes],
            15 => [false, Timesheet::BILLABLE_AUTOMATIC,  true,   $customerYes, $projectYes, $worktypeYes],
            16 => [true,  Timesheet::BILLABLE_DEFAULT,    true,   $customerNo, $projectNo, $worktypeNo],
            17 => [false, Timesheet::BILLABLE_DEFAULT,    false,  $customerNo, $projectNo, $worktypeNo],
            18 => [true,  Timesheet::BILLABLE_NO,         false,  $customerNo, $projectNo, $worktypeNo],
            19 => [false, Timesheet::BILLABLE_NO,         false,  $customerNo, $projectNo, $worktypeNo],
            20 => [true,  Timesheet::BILLABLE_YES,        true,   $customerNo, $projectNo, $worktypeNo],
            21 => [false, Timesheet::BILLABLE_YES,        true,   $customerNo, $projectNo, $worktypeNo],
            22 => [true,  Timesheet::BILLABLE_AUTOMATIC,  false,   $customerNo, $projectNo, $worktypeNo],
            23 => [false, Timesheet::BILLABLE_AUTOMATIC,  false,  $customerNo, $projectNo, $worktypeNo],
            24 => [true,  Timesheet::BILLABLE_DEFAULT,    true,   $customerNo, $projectYes, $worktypeNo],
            25 => [false, Timesheet::BILLABLE_DEFAULT,    false,  $customerNo, $projectYes, $worktypeNo],
            26 => [true,  Timesheet::BILLABLE_NO,         false,  $customerNo, $projectYes, $worktypeNo],
            27 => [false, Timesheet::BILLABLE_NO,         false,  $customerNo, $projectYes, $worktypeNo],
            28 => [true,  Timesheet::BILLABLE_YES,        true,   $customerNo, $projectYes, $worktypeNo],
            29 => [false, Timesheet::BILLABLE_YES,        true,   $customerNo, $projectYes, $worktypeNo],
            30 => [true,  Timesheet::BILLABLE_AUTOMATIC,  false,   $customerNo, $projectYes, $worktypeNo],
            31 => [false, Timesheet::BILLABLE_AUTOMATIC,  false,  $customerNo, $projectYes, $worktypeNo],
            32 => [true,  Timesheet::BILLABLE_DEFAULT,    true,   $customerNo, $projectNo, $worktypeYes],
            33 => [false, Timesheet::BILLABLE_DEFAULT,    false,  $customerNo, $projectNo, $worktypeYes],
            34 => [true,  Timesheet::BILLABLE_NO,         false,  $customerNo, $projectNo, $worktypeYes],
            35 => [false, Timesheet::BILLABLE_NO,         false,  $customerNo, $projectNo, $worktypeYes],
            36 => [true,  Timesheet::BILLABLE_YES,        true,   $customerNo, $projectNo, $worktypeYes],
            37 => [false, Timesheet::BILLABLE_YES,        true,   $customerNo, $projectNo, $worktypeYes],
            38 => [true,  Timesheet::BILLABLE_AUTOMATIC,  false,   $customerNo, $projectNo, $worktypeYes],
            39 => [false, Timesheet::BILLABLE_AUTOMATIC,  false,  $customerNo, $projectNo, $worktypeYes],
            40 => [true,  Timesheet::BILLABLE_DEFAULT,    true,   $customerYes, $projectNo, $worktypeNo],
            41 => [false, Timesheet::BILLABLE_DEFAULT,    false,  $customerYes, $projectNo, $worktypeNo],
            42 => [true,  Timesheet::BILLABLE_NO,         false,  $customerYes, $projectNo, $worktypeNo],
            43 => [false, Timesheet::BILLABLE_NO,         false,  $customerYes, $projectNo, $worktypeNo],
            44 => [true,  Timesheet::BILLABLE_YES,        true,   $customerYes, $projectNo, $worktypeNo],
            45 => [false, Timesheet::BILLABLE_YES,        true,   $customerYes, $projectNo, $worktypeNo],
            46 => [true,  Timesheet::BILLABLE_AUTOMATIC,  false,   $customerYes, $projectNo, $worktypeNo],
            47 => [false, Timesheet::BILLABLE_AUTOMATIC,  false,  $customerYes, $projectNo, $worktypeNo],
            48 => [true,  Timesheet::BILLABLE_DEFAULT,    true,   $customerYes, $projectNo, $worktypeYes],
            49 => [false, Timesheet::BILLABLE_DEFAULT,    false,  $customerYes, $projectNo, $worktypeYes],
            50 => [true,  Timesheet::BILLABLE_NO,         false,  $customerYes, $projectNo, $worktypeYes],
            51 => [false, Timesheet::BILLABLE_NO,         false,  $customerYes, $projectNo, $worktypeYes],
            52 => [true,  Timesheet::BILLABLE_YES,        true,   $customerYes, $projectNo, $worktypeYes],
            53 => [false, Timesheet::BILLABLE_YES,        true,   $customerYes, $projectNo, $worktypeYes],
            54 => [true,  Timesheet::BILLABLE_AUTOMATIC,  false,   $customerYes, $projectNo, $worktypeYes],
            55 => [false, Timesheet::BILLABLE_AUTOMATIC,  false,  $customerYes, $projectNo, $worktypeYes],
            56 => [true,  Timesheet::BILLABLE_DEFAULT,    true,   $customerYes, $projectYes, $worktypeNo],
            57 => [false, Timesheet::BILLABLE_DEFAULT,    false,  $customerYes, $projectYes, $worktypeNo],
            58 => [true,  Timesheet::BILLABLE_NO,         false,  $customerYes, $projectYes, $worktypeNo],
            59 => [false, Timesheet::BILLABLE_NO,         false,  $customerYes, $projectYes, $worktypeNo],
            60 => [true,  Timesheet::BILLABLE_YES,        true,   $customerYes, $projectYes, $worktypeNo],
            61 => [false, Timesheet::BILLABLE_YES,        true,   $customerYes, $projectYes, $worktypeNo],
            62 => [true,  Timesheet::BILLABLE_AUTOMATIC,  false,   $customerYes, $projectYes, $worktypeNo],
            63 => [false, Timesheet::BILLABLE_AUTOMATIC,  false,  $customerYes, $projectYes, $worktypeNo],
            64 => [true,  Timesheet::BILLABLE_DEFAULT,    true,   $customerNo, $projectYes, $worktypeYes],
            65 => [false, Timesheet::BILLABLE_DEFAULT,    false,  $customerNo, $projectYes, $worktypeYes],
            66 => [true,  Timesheet::BILLABLE_NO,         false,  $customerNo, $projectYes, $worktypeYes],
            67 => [false, Timesheet::BILLABLE_NO,         false,  $customerNo, $projectYes, $worktypeYes],
            68 => [true,  Timesheet::BILLABLE_YES,        true,   $customerNo, $projectYes, $worktypeYes],
            69 => [false, Timesheet::BILLABLE_YES,        true,   $customerNo, $projectYes, $worktypeYes],
            70 => [true,  Timesheet::BILLABLE_AUTOMATIC,  false,   $customerNo, $projectYes, $worktypeYes],
            71 => [false, Timesheet::BILLABLE_AUTOMATIC,  false,  $customerNo, $projectYes, $worktypeYes],
        ];
    }
}
