<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209161800 extends AbstractMigration {
 public function getDescription():string{return 'Vault quota and object reservation ledger';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{
  $this->addSql('CREATE TABLE workspace_vault_quota (owner_id INT NOT NULL PRIMARY KEY, reserved_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0, reserved_objects INT UNSIGNED NOT NULL DEFAULT 0) DEFAULT CHARACTER SET utf8mb4');
  $this->addSql("CREATE TABLE workspace_vault_object (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY, owner_id INT NOT NULL, size_bytes INT UNSIGNED NOT NULL, key_version SMALLINT UNSIGNED NOT NULL, state VARCHAR(16) NOT NULL, created_at DATETIME NOT NULL, INDEX vault_owner_state (owner_id,state), CONSTRAINT vault_quota_owner_fk FOREIGN KEY(owner_id) REFERENCES workspace_vault_quota(owner_id) ON DELETE RESTRICT) DEFAULT CHARACTER SET utf8mb4");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_vault_object');$this->addSql('DROP TABLE workspace_vault_quota');}
}
