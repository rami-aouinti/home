<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261210007000 extends AbstractMigration
{
 public function getDescription(): string { return 'Media labels and virtual collections'; }
 public function isTransactional(): bool { return false; }
 public function up(Schema $schema): void {
  $this->addSql('CREATE TABLE IF NOT EXISTS portfolio_media_label (id CHAR(32) NOT NULL, kind VARCHAR(16) NOT NULL, name VARCHAR(100) NOT NULL, PRIMARY KEY(id), UNIQUE INDEX UNIQ_MEDIA_LABEL (kind,name)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
  $this->addSql('CREATE TABLE IF NOT EXISTS portfolio_media_label_link (asset_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, label_id CHAR(32) NOT NULL, PRIMARY KEY(asset_id,label_id), INDEX IDX_MEDIA_LABEL_LINK (label_id), CONSTRAINT FK_MLL_ASSET FOREIGN KEY (asset_id) REFERENCES portfolio_media(id) ON DELETE CASCADE, CONSTRAINT FK_MLL_LABEL FOREIGN KEY (label_id) REFERENCES portfolio_media_label(id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
 }
 public function down(Schema $schema): void {
  $this->addSql('DROP TABLE portfolio_media_label_link');
  $this->addSql('DROP TABLE portfolio_media_label');
 }
}
