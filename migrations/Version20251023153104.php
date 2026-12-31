<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251023153104 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` CHANGE shipping_name shipping_name VARCHAR(255) DEFAULT NULL, CHANGE shipping_phone shipping_phone VARCHAR(20) DEFAULT NULL, CHANGE shipping_address shipping_address LONGTEXT DEFAULT NULL, CHANGE shipping_city shipping_city VARCHAR(100) DEFAULT NULL, CHANGE payment_method payment_method VARCHAR(50) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` CHANGE shipping_name shipping_name VARCHAR(255) NOT NULL, CHANGE shipping_phone shipping_phone VARCHAR(20) NOT NULL, CHANGE shipping_address shipping_address LONGTEXT NOT NULL, CHANGE shipping_city shipping_city VARCHAR(100) NOT NULL, CHANGE payment_method payment_method VARCHAR(50) NOT NULL');
    }
}
