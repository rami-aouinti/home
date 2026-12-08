<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208180500 extends AbstractMigration
{
 public function getDescription(): string {return 'Encrypted Google Calendar connection and one-time OAuth state storage';}
 public function isTransactional(): bool {return false;}
 public function up(Schema $schema): void {
  $this->addSql('CREATE TABLE workspace_google_connection (owner_id INT NOT NULL PRIMARY KEY, access_cipher TEXT NOT NULL, refresh_cipher TEXT DEFAULT NULL, expires_at DATETIME NOT NULL, scope VARCHAR(512) NOT NULL, updated_at DATETIME NOT NULL, revision INT NOT NULL DEFAULT 1) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE workspace_google_oauth_state (state_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY, owner_id INT NOT NULL, verifier_cipher TEXT NOT NULL, expires_at DATETIME NOT NULL, INDEX google_state_owner (owner_id), INDEX google_state_expiry (expires_at)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema): void {$this->addSql('DROP TABLE workspace_google_oauth_state');$this->addSql('DROP TABLE workspace_google_connection');}
}
