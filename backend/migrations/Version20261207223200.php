<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261207223200 extends AbstractMigration
{
 public function getDescription(): string { return 'Administrators and revocable hashed access tokens'; }
 public function up(Schema $schema): void
 {
  $this->addSql('CREATE TABLE portfolio_admin (id INT AUTO_INCREMENT NOT NULL PRIMARY KEY, email VARCHAR(254) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 1) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE portfolio_admin_token (token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY, admin_id INT NOT NULL, expires_at DATETIME NOT NULL, INDEX token_expiry (expires_at), CONSTRAINT token_admin_fk FOREIGN KEY (admin_id) REFERENCES portfolio_admin(id) ON DELETE CASCADE)');
 }
 public function down(Schema $schema): void { $this->addSql('DROP TABLE portfolio_admin_token'); $this->addSql('DROP TABLE portfolio_admin'); }
}
