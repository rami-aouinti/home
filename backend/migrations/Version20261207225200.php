<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261207225200 extends AbstractMigration
{
 public function getDescription(): string { return 'Generated CV document history and explicit publication'; }
 public function up(Schema $schema): void
 {
  $this->addSql('CREATE TABLE portfolio_cv (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, locale VARCHAR(2) NOT NULL, template VARCHAR(16) NOT NULL, size_bytes INT NOT NULL, sha256 CHAR(64) NOT NULL, source_hash CHAR(64) NOT NULL, created_at DATETIME NOT NULL, actor_id INT NOT NULL, INDEX cv_created (created_at,id))');
  $this->addSql('CREATE TABLE portfolio_cv_publication (locale VARCHAR(2) NOT NULL, template VARCHAR(16) NOT NULL, cv_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, PRIMARY KEY(locale,template), CONSTRAINT cv_publication_fk FOREIGN KEY(cv_id) REFERENCES portfolio_cv(id))');
 }
 public function down(Schema $schema): void { $this->addSql('DROP TABLE portfolio_cv_publication'); $this->addSql('DROP TABLE portfolio_cv'); }
}
