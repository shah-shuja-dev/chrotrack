<?php

declare(strict_types=1);

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace DoctrineMigrations;

use App\Doctrine\AbstractMigration;
use Doctrine\DBAL\Schema\Schema;

/**
 * Changing column sizes to prevent index length errors.
 *
 * @version 1.2
 */
final class Version20190813162649 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Changing column sizes to prevent index length errors';
    }

    public function up(Schema $schema): void
    {
        $activity = $schema->getTable('chrotrack_activities');
        $name = $activity->getColumn('name');
        if ($name->getLength() !== 150) {
            $name->setLength(150);
        }

        $project = $schema->getTable('chrotrack_projects');
        $name = $project->getColumn('name');
        if ($name->getLength() !== 150) {
            $name->setLength(150);
        }

        $customer = $schema->getTable('chrotrack_customers');
        $name = $customer->getColumn('name');
        if ($name->getLength() !== 150) {
            $name->setLength(150);
        }
        $customer->getColumn('timezone')->setLength(64);
    }

    public function down(Schema $schema): void
    {
        $activity = $schema->getTable('chrotrack_activities');
        $activity->getColumn('name')->setLength(255);

        $project = $schema->getTable('chrotrack_projects');
        $project->getColumn('name')->setLength(255);

        $customer = $schema->getTable('chrotrack_customers');
        $customer->getColumn('name')->setLength(255);
        $customer->getColumn('timezone')->setLength(255);
    }
}
