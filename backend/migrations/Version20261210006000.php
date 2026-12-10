<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261210006000 extends AbstractMigration
{
 public function getDescription(): string { return 'Media favorites and library query indexes'; }
 public function up(Schema $schema): void {
  $this->addSql('ALTER TABLE portfolio_media ADD favorite TINYINT(1) NOT NULL DEFAULT 0, ADD INDEX IDX_MEDIA_FAVORITE (favorite,deleted_at), ADD INDEX IDX_MEDIA_HASH (sha256)');
 }
 public function down(Schema $schema): void {
  $this->addSql('ALTER TABLE portfolio_media DROP INDEX IDX_MEDIA_FAVORITE, DROP INDEX IDX_MEDIA_HASH, DROP favorite');
 }
}
