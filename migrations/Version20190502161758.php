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
 * Creates the color columns on: customer, project, worktype.
 *
 * @version 1.0
 */
final class Version20190502161758 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creates the color columns on: customer, project, worktype';
    }

    public function up(Schema $schema): void
    {
        $customers = $schema->getTable('chrotrack_customers');
        $customers->addColumn('color', 'string', ['length' => 7, 'notnull' => false, 'default' => null]);

        $projects = $schema->getTable('chrotrack_projects');
        $projects->addColumn('color', 'string', ['length' => 7, 'notnull' => false, 'default' => null]);

        $worktypes = $schema->getTable('chrotrack_worktypes');
        $worktypes->addColumn('color', 'string', ['length' => 7, 'notnull' => false, 'default' => null]);
    }

    public function down(Schema $schema): void
    {
        $customers = $schema->getTable('chrotrack_customers');
        $customers->dropColumn('color');

        $projects = $schema->getTable('chrotrack_projects');
        $projects->dropColumn('color');

        $worktypes = $schema->getTable('chrotrack_worktypes');
        $worktypes->dropColumn('color');
    }
}
