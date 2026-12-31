<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Align the Messenger queue index with Symfony 7.4.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE messenger_messages
            DROP INDEX IDX_75EA56E016BA31DB,
            DROP INDEX IDX_75EA56E0E3BD61CE,
            DROP INDEX IDX_75EA56E0FB7336F0,
            ADD INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE messenger_messages
            DROP INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750,
            ADD INDEX IDX_75EA56E016BA31DB (delivered_at),
            ADD INDEX IDX_75EA56E0E3BD61CE (available_at),
            ADD INDEX IDX_75EA56E0FB7336F0 (queue_name)');
    }
}
