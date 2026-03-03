<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Form;

use App\Entity\Worktype;
use App\Entity\Customer;
use App\Entity\Project;
use App\Form\WorktypeEditForm;
use Symfony\Component\Form\Test\TypeTestCase;

/**
 * @covers \App\Form\WorktypeEditForm
 */
class WorktypeEditFormTest extends TypeTestCase
{
    public function testWithGlobalNewWorktype()
    {
        $model = new Worktype();
        $form = $this->factory->createBuilder(WorktypeEditForm::class, $model);

        $attr = $form->getFormConfig()->getOption('attr');
        self::assertArrayHasKey('data-form-event', $attr);
        self::assertEquals('chrotrack.worktypeUpdate', $attr['data-form-event']);

        self::assertTrue($form->has('name'));
        self::assertTrue($form->has('comment'));
        self::assertTrue($form->has('project'));
        self::assertTrue($form->has('color'));
        self::assertTrue($form->has('metaFields'));
        self::assertTrue($form->has('visible'));
        self::assertFalse($form->has('budget'));
        self::assertFalse($form->has('timeBudget'));
        self::assertFalse($form->has('budgetType'));
    }

    public function testWithGlobalNewWorktypeAndOptionsBudget()
    {
        $model = new Worktype();
        $form = $this->factory->createBuilder(WorktypeEditForm::class, $model, [
            'include_budget' => true,
        ]);
        self::assertTrue($form->has('budget'));
        self::assertFalse($form->has('timeBudget'));
        self::assertTrue($form->has('budgetType'));
    }

    public function testWithGlobalNewWorktypeAndOptionsTimeBudget()
    {
        $model = new Worktype();
        $form = $this->factory->createBuilder(WorktypeEditForm::class, $model, [
            'include_time' => true,
        ]);
        self::assertFalse($form->has('budget'));
        self::assertTrue($form->has('timeBudget'));
        self::assertTrue($form->has('budgetType'));
    }

    public function testWithGlobalNewWorktypeAndOptionsAllBudget()
    {
        $model = new Worktype();
        $form = $this->factory->createBuilder(WorktypeEditForm::class, $model, [
            'include_budget' => true,
            'include_time' => true,
        ]);
        self::assertTrue($form->has('budget'));
        self::assertTrue($form->has('timeBudget'));
        self::assertTrue($form->has('budgetType'));
    }

    public function testWithGlobalExistingWorktypeAndOptions()
    {
        $model = $this->createMock(Worktype::class);
        $model->expects($this->once())->method('getId')->willReturn(1);
        $model->expects($this->atLeast(1))->method('isGlobal')->willReturn(true);
        $form = $this->factory->createBuilder(WorktypeEditForm::class, $model, [
            'include_budget' => true,
        ]);
        self::assertFalse($form->has('project'));
        self::assertTrue($form->has('budget'));
        self::assertFalse($form->has('timeBudget'));
    }

    public function testWithNonGlobalExistingWorktypeAndOptions()
    {
        $project = new Project();
        $customer = new Customer('foo');
        $project->setCustomer($customer);
        $model = $this->createMock(Worktype::class);

        $model->expects($this->any())->method('getId')->willReturn(1);
        $model->expects($this->any())->method('getProject')->willReturn($project);
        $form = $this->factory->createBuilder(WorktypeEditForm::class, $model, [
            'include_budget' => true,
            'include_time' => true,
        ]);
        self::assertTrue($form->has('name'));
        self::assertTrue($form->has('comment'));
        self::assertTrue($form->has('project'));
        self::assertTrue($form->has('color'));
        self::assertTrue($form->has('metaFields'));
        self::assertTrue($form->has('visible'));
        self::assertTrue($form->has('project'));
        self::assertTrue($form->has('budget'));
        self::assertTrue($form->has('timeBudget'));
    }
}
