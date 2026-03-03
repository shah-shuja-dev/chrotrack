<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Form\Helper;

use App\Entity\Worktype;
use App\Form\Helper\WorktypeHelper;
use App\Tests\Mocks\SystemConfigurationFactory;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\Form\Helper\WorktypeHelper
 */
class WorktypeHelperTest extends TestCase
{
    private function createSut(string $format): WorktypeHelper
    {
        $config = SystemConfigurationFactory::createStub(['worktype.choice_pattern' => $format]);
        $helper = new WorktypeHelper($config);

        return $helper;
    }

    public function testInvalidPattern(): void
    {
        $helper = $this->createSut('sdfsdf');
        self::assertEquals(WorktypeHelper::PATTERN_NAME, $helper->getChoicePattern());
    }

    public function testGetChoicePattern(): void
    {
        $helper = $this->createSut(
            WorktypeHelper::PATTERN_NAME . WorktypeHelper::PATTERN_SPACER .
            WorktypeHelper::PATTERN_COMMENT
        );

        self::assertEquals(
            WorktypeHelper::PATTERN_NAME . WorktypeHelper::SPACER .
            WorktypeHelper::PATTERN_COMMENT,
            $helper->getChoicePattern()
        );
    }

    public function testGetChoiceLabel(): void
    {
        $helper = $this->createSut(WorktypeHelper::PATTERN_NAME . WorktypeHelper::PATTERN_SPACER . WorktypeHelper::PATTERN_COMMENT);

        $worktype = new Worktype();
        $worktype->setName(' - --- - -FOO BAR- --- -  -  - ');
        self::assertEquals('--- - -FOO BAR- ---', $helper->getChoiceLabel($worktype));

        $worktype->setName('FOO BAR');
        $worktype->setComment('Lorem Ipsum');
        self::assertEquals('FOO BAR - Lorem Ipsum', $helper->getChoiceLabel($worktype));
    }
}
