<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261210004000 extends AbstractMigration
{
 public function getDescription(): string { return 'Add reversible media trash'; }
 public function up(Schema $schema): void { $this->addSql('ALTER TABLE portfolio_media ADD deleted_at DATETIME DEFAULT NULL, ADD INDEX IDX_MEDIA_DELETED (deleted_at)'); }
 public function down(Schema $schema): void { $this->addSql('ALTER TABLE portfolio_media DROP INDEX IDX_MEDIA_DELETED, DROP deleted_at'); }
}
