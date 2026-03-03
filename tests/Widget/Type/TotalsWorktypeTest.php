<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Widget\Type;

use App\Entity\User;
use App\Repository\WorktypeRepository;
use App\Widget\Type\AbstractWidgetType;
use App\Widget\Type\TotalsWorktype;

/**
 * @covers \App\Widget\Type\TotalsWorktype
 */
class TotalsWorktypeTest extends AbstractWidgetTest
{
    /** @var User */
    private $user;

    protected function setUp(): void
    {
        parent::setUp();
        $user = new User();
        $user->setAlias('foo');

        $this->user = $user;
    }

    public function createSut(): TotalsWorktype
    {
        return $this->createWidget();
    }

    private function createWidget(int $results = 1): TotalsWorktype
    {
        $repository = $this->createMock(WorktypeRepository::class);
        $repository->expects($this->any())->method('countWorktypesForQuery')->willReturn($results);

        $widget = new TotalsWorktype($repository);
        $widget->setUser($this->user);

        return $widget;
    }

    public function getDefaultOptions(): array
    {
        return [
            'route' => 'admin_worktype',
            'icon' => 'worktype',
            'color' => 'red',
        ];
    }

    protected function assertDefaultData(AbstractWidgetType $sut)
    {
        self::assertEquals(1, $sut->getData());
    }

    public function testData()
    {
        $user = new User();
        $user->setAlias('foo');

        $sut = $this->createWidget(99);
        self::assertEquals('widget/widget-more.html.twig', $sut->getTemplateName());
        $sut->setUser($user);

        self::assertEquals(['view_worktype', 'view_teamlead_worktype', 'view_team_worktype'], $sut->getPermissions());
        self::assertEquals(99, $sut->getData([]));
    }
}
