<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208171000 extends AbstractMigration
{
 public function getDescription(): string { return 'Owner scoped personal projects and tasks'; }
 public function isTransactional(): bool { return false; }
 public function up(Schema $schema): void
 {
  $this->addSql('CREATE TABLE workspace_project (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, owner_id INT NOT NULL, name VARCHAR(150) NOT NULL, description TEXT NOT NULL, color VARCHAR(16) NOT NULL, revision INT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE KEY project_owner_id (owner_id,id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE workspace_task (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, owner_id INT NOT NULL, project_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, title VARCHAR(200) NOT NULL, description TEXT NOT NULL, status VARCHAR(16) NOT NULL, priority VARCHAR(16) NOT NULL, due_date DATE DEFAULT NULL, revision INT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, completed_at DATETIME DEFAULT NULL, INDEX task_owner_status (owner_id,status,updated_at), INDEX task_owner_due (owner_id,due_date), INDEX task_project (owner_id,project_id), CONSTRAINT workspace_task_project_fk FOREIGN KEY (owner_id,project_id) REFERENCES workspace_project(owner_id,id) ON DELETE RESTRICT) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE workspace_task_event (id BIGINT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, task_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, event VARCHAR(32) NOT NULL, status VARCHAR(16) NOT NULL, created_at DATETIME NOT NULL, INDEX task_event_owner (owner_id,task_id,id), CONSTRAINT workspace_task_event_fk FOREIGN KEY (task_id) REFERENCES workspace_task(id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema): void { $this->addSql('DROP TABLE workspace_task_event');$this->addSql('DROP TABLE workspace_task');$this->addSql('DROP TABLE workspace_project'); }
}
