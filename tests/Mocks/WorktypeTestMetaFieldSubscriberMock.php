<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Mocks;

use App\Entity\WorktypeMeta;
use App\Event\WorktypeMetaDefinitionEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Length;

class WorktypeTestMetaFieldSubscriberMock implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            WorktypeMetaDefinitionEvent::class => ['loadMeta', 200],
        ];
    }

    public function loadMeta(WorktypeMetaDefinitionEvent $event)
    {
        $definition = (new WorktypeMeta())
            ->setName('metatestmock')
            ->setType(TextType::class)
            ->addConstraint(new Length(['max' => 200]))
            ->setIsVisible(true);

        $event->getEntity()->setMetaField($definition);

        $definition = (new WorktypeMeta())
            ->setName('foobar')
            ->setType(IntegerType::class)
            ->setIsVisible(false);

        $event->getEntity()->setMetaField($definition);
    }
}
