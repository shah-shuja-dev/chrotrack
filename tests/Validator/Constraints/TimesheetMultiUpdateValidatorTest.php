<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Validator\Constraints;

use App\Entity\Worktype;
use App\Entity\Customer;
use App\Entity\Project;
use App\Form\MultiUpdate\TimesheetMultiUpdateDTO;
use App\Validator\Constraints\TimesheetMultiUpdate as TimesheetMultiUpdateConstraint;
use App\Validator\Constraints\TimesheetMultiUpdateValidator;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * @covers \App\Validator\Constraints\TimesheetMultiUpdate
 * @covers \App\Validator\Constraints\TimesheetMultiUpdateValidator
 * @extends ConstraintValidatorTestCase<TimesheetMultiUpdateValidator>
 */
class TimesheetMultiUpdateValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): TimesheetMultiUpdateValidator
    {
        return new TimesheetMultiUpdateValidator();
    }

    public function testConstraintIsInvalid()
    {
        $this->expectException(UnexpectedTypeException::class);

        $this->validator->validate('foo', new NotBlank());
    }

    public function testProjectMismatch()
    {
        $worktype = new Worktype();
        $project1 = new Project();
        $project2 = new Project();
        $worktype->setProject($project1);

        $timesheet = new TimesheetMultiUpdateDTO();
        $timesheet->setWorktype($worktype);
        $timesheet->setProject($project2);

        $this->validator->validate($timesheet, new TimesheetMultiUpdateConstraint(['message' => 'myMessage']));

        $this->buildViolation('Project mismatch, project specific worktype and timesheet project are different.')
            ->atPath('property.path.project')
            ->setCode(TimesheetMultiUpdateConstraint::WORKTYPE_PROJECT_MISMATCH_ERROR)
            ->assertRaised();
    }

    public function testProjectWithoutWorktype()
    {
        $timesheet = new TimesheetMultiUpdateDTO();
        $timesheet
            ->setProject(new Project())
        ;

        $this->validator->validate($timesheet, new TimesheetMultiUpdateConstraint(['message' => 'myMessage']));

        $this->buildViolation('You need to choose an worktype, if the project should be changed.')
            ->atPath('property.path.worktype')
            ->setCode(TimesheetMultiUpdateConstraint::MISSING_WORKTYPE_ERROR)
            ->assertRaised();
    }

    public function testWorktypeWithoutProject()
    {
        $timesheet = new TimesheetMultiUpdateDTO();
        $timesheet
            ->setWorktype((new Worktype())->setProject(new Project()))
        ;

        $this->validator->validate($timesheet, new TimesheetMultiUpdateConstraint(['message' => 'myMessage']));

        $this->buildViolation('Missing project.')
            ->atPath('property.path.project')
            ->setCode(TimesheetMultiUpdateConstraint::MISSING_PROJECT_ERROR)
            ->assertRaised();
    }

    public function testHourlyRateAndFixedRateInParallelAreNotAllowed()
    {
        $timesheet = new TimesheetMultiUpdateDTO();
        $timesheet->setHourlyRate(10.12);
        $timesheet->setFixedRate(123.45);

        $this->validator->validate($timesheet, new TimesheetMultiUpdateConstraint(['message' => 'myMessage']));

        $this->buildViolation('Cannot set hourly rate and fixed rate at the same time.')
            ->atPath('property.path.fixedRate')
            ->setCode(TimesheetMultiUpdateConstraint::HOURLY_RATE_FIXED_RATE)
            ->buildNextViolation('Cannot set hourly rate and fixed rate at the same time.')
            ->atPath('property.path.hourlyRate')
            ->setCode(TimesheetMultiUpdateConstraint::HOURLY_RATE_FIXED_RATE)
            ->assertRaised();
    }

    public function testDisabledValues()
    {
        $customer = new Customer('foo');
        $customer->setVisible(false);
        $worktype = new Worktype();
        $worktype->setVisible(false);
        $project = new Project();
        $project->setVisible(false);
        $project->setCustomer($customer);
        $worktype->setProject($project);

        $timesheet = new TimesheetMultiUpdateDTO();
        $timesheet->setWorktype($worktype);
        $timesheet->setProject($project);

        $this->validator->validate($timesheet, new TimesheetMultiUpdateConstraint(['message' => 'myMessage']));

        $this->buildViolation('Cannot assign a disabled worktype.')
            ->atPath('property.path.worktype')
            ->setCode(TimesheetMultiUpdateConstraint::DISABLED_WORKTYPE_ERROR)
            ->buildNextViolation('Cannot assign a disabled project.')
            ->atPath('property.path.project')
            ->setCode(TimesheetMultiUpdateConstraint::DISABLED_PROJECT_ERROR)
            ->buildNextViolation('Cannot assign a disabled customer.')
            ->atPath('property.path.customer')
            ->setCode(TimesheetMultiUpdateConstraint::DISABLED_CUSTOMER_ERROR)
            ->assertRaised();
    }
}
