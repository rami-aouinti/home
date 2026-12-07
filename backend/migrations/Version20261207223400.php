<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261207223400 extends AbstractMigration
{
 public function getDescription(): string { return 'Versioned profile drafts and publication audit'; }
 public function up(Schema $schema): void
 {
  $this->addSql('CREATE TABLE portfolio_profile_draft (locale VARCHAR(2) NOT NULL PRIMARY KEY, payload JSON NOT NULL, revision INT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL, updated_by INT DEFAULT NULL)');
  $this->addSql("INSERT INTO portfolio_profile_draft (locale,payload,revision,updated_at) SELECT locale,JSON_OBJECT('name',name,'headline',headline,'summary',summary,'portraitUrl',portrait_url,'resumeUrl',resume_url,'githubUrl',github_url),1,UTC_TIMESTAMP() FROM portfolio_profile");
  $this->addSql('CREATE TABLE portfolio_profile_audit (id BIGINT AUTO_INCREMENT PRIMARY KEY, locale VARCHAR(2) NOT NULL, revision INT NOT NULL, action VARCHAR(16) NOT NULL, actor_id INT NOT NULL, created_at DATETIME NOT NULL, INDEX profile_audit_locale (locale,id))');
 }
 public function down(Schema $schema): void { $this->addSql('DROP TABLE portfolio_profile_audit'); $this->addSql('DROP TABLE portfolio_profile_draft'); }
}
