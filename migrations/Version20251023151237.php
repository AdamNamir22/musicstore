<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251023151237 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_F5299398551F0F81 ON `order`');
        $this->addSql('ALTER TABLE `order` ADD shipping_phone VARCHAR(20) NOT NULL, ADD shipping_address LONGTEXT NOT NULL, ADD shipping_city VARCHAR(100) NOT NULL, ADD shipping_zip_code VARCHAR(20) DEFAULT NULL, ADD shipping_country VARCHAR(100) DEFAULT NULL, ADD latitude NUMERIC(10, 7) DEFAULT NULL, ADD longitude NUMERIC(10, 7) DEFAULT NULL, ADD payment_method VARCHAR(50) NOT NULL, ADD notes LONGTEXT DEFAULT NULL, CHANGE order_number shipping_name VARCHAR(255) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` DROP shipping_phone, DROP shipping_address, DROP shipping_city, DROP shipping_zip_code, DROP shipping_country, DROP latitude, DROP longitude, DROP payment_method, DROP notes, CHANGE shipping_name order_number VARCHAR(255) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_F5299398551F0F81 ON `order` (order_number)');
    }
}
