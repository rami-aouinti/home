<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261210005000 extends AbstractMigration
{
 public function getDescription(): string { return 'Track non-destructive image versions and media copy lineage'; }
 public function up(Schema $schema): void
 {
  $this->addSql('ALTER TABLE portfolio_media ADD source_asset_id CHAR(32) DEFAULT NULL, ADD root_asset_id CHAR(32) DEFAULT NULL, ADD transformation JSON DEFAULT NULL, ADD INDEX IDX_MEDIA_SOURCE (source_asset_id), ADD INDEX IDX_MEDIA_ROOT (root_asset_id)');
 }
 public function down(Schema $schema): void
 {
  $this->addSql('ALTER TABLE portfolio_media DROP INDEX IDX_MEDIA_SOURCE, DROP INDEX IDX_MEDIA_ROOT, DROP source_asset_id, DROP root_asset_id, DROP transformation');
 }
}
