<?php

/*
 * This file is part of package:
 * Sylius RMA Plugin
 *
 * @copyright MADCODERS Team (www.madcoders.co)
 * @licence For the full copyright and license information, please view the LICENSE
 *
 * Architects of this package:
 * @author Leonid Moshko <l.moshko@madcoders.pl>
 * @author Piotr Lewandowski <p.lewandowski@madcoders.pl>
 */

declare(strict_types=1);

namespace Madcoders\SyliusRmaPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds seasonal return deadline rules (#99): orders placed in a date window, in selected channels,
 * get a longer return window on selected reasons. Rules link to channels and reasons through join
 * tables that are cleaned up when either side is deleted. With no rule defined every order behaves
 * exactly as before, so no data change is needed.
 */
final class Version20261130000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create madcoders_rma_seasonal_return_deadline with its channel and reason join tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE madcoders_rma_seasonal_return_deadline (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, enabled TINYINT(1) NOT NULL, placed_from DATE NOT NULL, placed_to DATE NOT NULL, type VARCHAR(20) NOT NULL, days INT DEFAULT NULL, until_date DATE DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_C71503AC77153098 (code), PRIMARY KEY(id)) DEFAULT CHARACTER SET UTF8 COLLATE `UTF8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE madcoders_rma_seasonal_return_deadline_channels (seasonal_return_deadline_id INT NOT NULL, channel_id INT NOT NULL, INDEX IDX_68C04CA87143D26 (seasonal_return_deadline_id), INDEX IDX_68C04CA872F5A1AA (channel_id), PRIMARY KEY(seasonal_return_deadline_id, channel_id)) DEFAULT CHARACTER SET UTF8 COLLATE `UTF8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE madcoders_rma_seasonal_return_deadline_reasons (seasonal_return_deadline_id INT NOT NULL, reason_id INT NOT NULL, INDEX IDX_A2EF95687143D26 (seasonal_return_deadline_id), INDEX IDX_A2EF956859BB1592 (reason_id), PRIMARY KEY(seasonal_return_deadline_id, reason_id)) DEFAULT CHARACTER SET UTF8 COLLATE `UTF8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE madcoders_rma_seasonal_return_deadline_channels ADD CONSTRAINT FK_68C04CA87143D26 FOREIGN KEY (seasonal_return_deadline_id) REFERENCES madcoders_rma_seasonal_return_deadline (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE madcoders_rma_seasonal_return_deadline_channels ADD CONSTRAINT FK_68C04CA872F5A1AA FOREIGN KEY (channel_id) REFERENCES sylius_channel (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE madcoders_rma_seasonal_return_deadline_reasons ADD CONSTRAINT FK_A2EF95687143D26 FOREIGN KEY (seasonal_return_deadline_id) REFERENCES madcoders_rma_seasonal_return_deadline (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE madcoders_rma_seasonal_return_deadline_reasons ADD CONSTRAINT FK_A2EF956859BB1592 FOREIGN KEY (reason_id) REFERENCES madcoders_rma_order_return_reason (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE madcoders_rma_seasonal_return_deadline_channels DROP FOREIGN KEY FK_68C04CA87143D26');
        $this->addSql('ALTER TABLE madcoders_rma_seasonal_return_deadline_channels DROP FOREIGN KEY FK_68C04CA872F5A1AA');
        $this->addSql('ALTER TABLE madcoders_rma_seasonal_return_deadline_reasons DROP FOREIGN KEY FK_A2EF95687143D26');
        $this->addSql('ALTER TABLE madcoders_rma_seasonal_return_deadline_reasons DROP FOREIGN KEY FK_A2EF956859BB1592');
        $this->addSql('DROP TABLE madcoders_rma_seasonal_return_deadline_channels');
        $this->addSql('DROP TABLE madcoders_rma_seasonal_return_deadline_reasons');
        $this->addSql('DROP TABLE madcoders_rma_seasonal_return_deadline');
    }
}
