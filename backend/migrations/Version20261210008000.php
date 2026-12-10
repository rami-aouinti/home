<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261210008000 extends AbstractMigration
{
 public function getDescription(): string { return 'Composite media indexes for folder, publication and duplicate lookup'; }
 public function isTransactional(): bool { return false; }
 public function up(Schema $schema): void {
  $this->addSql('ALTER TABLE portfolio_media ADD INDEX IDX_MEDIA_FOLDER_DATE (folder_id,deleted_at,created_at,id), ADD INDEX IDX_MEDIA_PUBLIC_DATE (published,deleted_at,created_at,id), ADD INDEX IDX_MEDIA_ACTIVE_DATE (deleted_at,created_at,id), ADD INDEX IDX_MEDIA_HASH_ACTIVE (sha256,deleted_at,id)');
 }
 public function down(Schema $schema): void {
  $this->addSql('ALTER TABLE portfolio_media DROP INDEX IDX_MEDIA_FOLDER_DATE, DROP INDEX IDX_MEDIA_PUBLIC_DATE, DROP INDEX IDX_MEDIA_ACTIVE_DATE, DROP INDEX IDX_MEDIA_HASH_ACTIVE');
 }
}
