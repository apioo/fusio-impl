<?php

declare(strict_types=1);

namespace Fusio\Impl\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds the PKCE code challenge to the app code table
 */
final class Version20261212000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add PKCE code challenge';
    }

    public function up(Schema $schema): void
    {
        $appCodeTable = $schema->getTable('fusio_app_code');
        if (!$appCodeTable->hasColumn('code_challenge')) {
            $appCodeTable->addColumn('code_challenge', 'string', ['length' => 128, 'notnull' => false, 'default' => null]);
        }
    }

    public function down(Schema $schema): void
    {
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
