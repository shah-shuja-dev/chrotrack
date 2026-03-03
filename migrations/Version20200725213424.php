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
 * Creates the worktype teams table.
 *
 * @version 1.10
 */
final class Version20200725213424 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creates the worktype teams table';
    }

    public function up(Schema $schema): void
    {
        $worktypeTeams = $schema->createTable('chrotrack_worktypes_teams');
        $worktypeTeams->addColumn('worktype_id', 'integer', ['length' => 11, 'notnull' => true]);
        $worktypeTeams->addColumn('team_id', 'integer', ['length' => 11, 'notnull' => true]);
        $worktypeTeams->addForeignKeyConstraint('chrotrack_worktypes', ['worktype_id'], ['id'], ['onDelete' => 'CASCADE'], 'FK_986998DA81C06096');
        $worktypeTeams->addForeignKeyConstraint('chrotrack_teams', ['team_id'], ['id'], ['onDelete' => 'CASCADE'], 'FK_986998DA296CD8AE');
        $worktypeTeams->setPrimaryKey(['worktype_id', 'team_id']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('chrotrack_worktypes_teams');
    }
}
