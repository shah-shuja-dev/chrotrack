<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Invoice\Hydrator;

use App\Worktype\WorktypeStatisticService;
use App\Invoice\Hydrator\InvoiceModelWorktypeHydrator;
use App\Tests\Invoice\Renderer\RendererTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\Invoice\Hydrator\InvoiceModelWorktypeHydrator
 */
class InvoiceModelWorktypeHydratorTest extends TestCase
{
    use RendererTestTrait;

    public function testHydrate()
    {
        $model = $this->getInvoiceModel();

        $sut = new InvoiceModelWorktypeHydrator($this->createMock(WorktypeStatisticService::class));

        $result = $sut->hydrate($model);
        $this->assertModelStructure($result);
    }

    protected function assertModelStructure(array $model)
    {
        $keys = [
            'worktype.id',
            'worktype.name',
            'worktype.comment',
            'worktype.meta.foo-worktype',
            'worktype.budget_open',
            'worktype.budget_open_plain',
            'worktype.time_budget_open',
            'worktype.time_budget_open_plain',
            'worktype.1.id',
            'worktype.1.name',
            'worktype.1.comment',
            'worktype.1.meta.foo-worktype',
            'worktype.1.budget_open',
            'worktype.1.budget_open_plain',
            'worktype.1.time_budget_open',
            'worktype.1.time_budget_open_plain',
        ];

        $givenKeys = array_keys($model);
        sort($keys);
        sort($givenKeys);

        $this->assertEquals($keys, $givenKeys);
    }
}
