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
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Schema\Schema;

/**
 * Migrates the data from entity tables to user specific rate tables
 *
 * @version 1.8
 */
final class Version20200205115244 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Migrates the data from entity tables to user specific rate tables';
    }

    public function up(Schema $schema): void
    {
        $migrates = [
            ['chrotrack_activities', 'activity_id', 'chrotrack_activities_rates'],
            ['chrotrack_projects', 'project_id', 'chrotrack_projects_rates'],
            ['chrotrack_customers', 'customer_id', 'chrotrack_customers_rates'],
        ];

        foreach ($migrates as $migrateOpts) {
            $tableName = $migrateOpts[0];
            $fieldName = $migrateOpts[1];
            $targetTable = $migrateOpts[2];

            $rules = $this->connection->prepare(
                'SELECT id, fixed_rate, hourly_rate FROM ' . $tableName . ' WHERE fixed_rate IS NOT NULL OR hourly_rate IS NOT NULL'
            );
            $result = $rules->executeQuery();

            foreach ($result->fetchAllAssociative() as $rateRule) {
                $isFixed = $rateRule['fixed_rate'] !== null;
                $rate = $rateRule['fixed_rate'] ?? $rateRule['hourly_rate'];
                $params = ['user_id' => null, $fieldName => $rateRule['id'], 'rate' => $rate, 'fixed' => $isFixed];

                $this->connection->insert($targetTable, $params, ['fixed' => ParameterType::BOOLEAN]);
            }
        }

        $schema->getTable('chrotrack_customers')->dropColumn('fixed_rate')->dropColumn('hourly_rate');
        $schema->getTable('chrotrack_projects')->dropColumn('fixed_rate')->dropColumn('hourly_rate');
        $schema->getTable('chrotrack_activities')->dropColumn('fixed_rate')->dropColumn('hourly_rate');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE chrotrack_customers ADD COLUMN fixed_rate NUMERIC(10, 2) DEFAULT NULL');
        $this->addSql('ALTER TABLE chrotrack_customers ADD COLUMN hourly_rate NUMERIC(10, 2) DEFAULT NULL');

        $this->addSql('ALTER TABLE chrotrack_projects ADD COLUMN fixed_rate NUMERIC(10, 2) DEFAULT NULL');
        $this->addSql('ALTER TABLE chrotrack_projects ADD COLUMN hourly_rate NUMERIC(10, 2) DEFAULT NULL');

        $this->addSql('ALTER TABLE chrotrack_activities ADD COLUMN fixed_rate NUMERIC(10, 2) DEFAULT NULL');
        $this->addSql('ALTER TABLE chrotrack_activities ADD COLUMN hourly_rate NUMERIC(10, 2) DEFAULT NULL');
    }
}
