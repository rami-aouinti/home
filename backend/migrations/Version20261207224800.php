<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261207224800 extends AbstractMigration
{
 public function getDescription(): string { return 'Persistent private and published media metadata'; }
 public function up(Schema $schema): void
 {
  $this->addSql('CREATE TABLE portfolio_media (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, filename VARCHAR(255) NOT NULL, mime VARCHAR(40) NOT NULL, size_bytes INT NOT NULL, sha256 CHAR(64) NOT NULL, alt_de VARCHAR(250) NOT NULL, alt_en VARCHAR(250) NOT NULL, width INT DEFAULT NULL, height INT DEFAULT NULL, published TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, actor_id INT NOT NULL, INDEX media_created (created_at,id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema): void { $this->addSql('DROP TABLE portfolio_media'); }
}
