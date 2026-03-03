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
 * @version 1.20.2
 */
final class Version20220531145920 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add invoice text columns to project and worktype';
    }

    public function up(Schema $schema): void
    {
        $worktypes = $schema->getTable('chrotrack_worktypes');
        $worktypes->addColumn('invoice_text', 'text', ['notnull' => false, 'default' => null]);

        $projects = $schema->getTable('chrotrack_projects');
        $projects->addColumn('invoice_text', 'text', ['notnull' => false, 'default' => null]);
    }

    public function down(Schema $schema): void
    {
        $worktypes = $schema->getTable('chrotrack_worktypes');
        $worktypes->dropColumn('invoice_text');

        $projects = $schema->getTable('chrotrack_projects');
        $projects->dropColumn('invoice_text');
    }
}
