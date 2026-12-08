<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208165000 extends AbstractMigration
{
 public function getDescription(): string { return 'Explicit workspace access, session identifiers and owner security audit'; }
 public function isTransactional(): bool { return false; }
 public function up(Schema $schema): void
 {
  $this->addSql('ALTER TABLE portfolio_admin ADD workspace_enabled TINYINT(1) NOT NULL DEFAULT 0');
  // Existing installation is single-owner. Only the earliest enabled administrator is enrolled automatically.
  $this->addSql('UPDATE portfolio_admin SET workspace_enabled=1 WHERE enabled=1 ORDER BY id ASC LIMIT 1');
  $this->addSql('ALTER TABLE portfolio_admin_token ADD session_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, ADD created_at DATETIME DEFAULT NULL');
  $this->addSql('UPDATE portfolio_admin_token SET session_id=LOWER(HEX(RANDOM_BYTES(16))), created_at=UTC_TIMESTAMP() WHERE session_id IS NULL');
  $this->addSql('ALTER TABLE portfolio_admin_token MODIFY session_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, MODIFY created_at DATETIME NOT NULL, ADD UNIQUE INDEX admin_session_id (session_id)');
  $this->addSql('CREATE TABLE workspace_security_audit (id BIGINT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, event VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, INDEX workspace_audit_owner (owner_id,id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema): void { $this->addSql('DROP TABLE workspace_security_audit'); $this->addSql('ALTER TABLE portfolio_admin_token DROP INDEX admin_session_id, DROP session_id, DROP created_at'); $this->addSql('ALTER TABLE portfolio_admin DROP workspace_enabled'); }
}
