<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261207225600 extends AbstractMigration
{
 public function getDescription(): string { return 'Private recruiter inbox, opportunities and aggregate CV requests'; }
 public function isTransactional(): bool { return false; }
 public function up(Schema $schema): void
 {
  $this->addSql('CREATE TABLE portfolio_contact (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,name VARCHAR(150) NOT NULL,email VARCHAR(254) NOT NULL,company VARCHAR(150) NOT NULL,message TEXT NOT NULL,locale VARCHAR(2) NOT NULL,status VARCHAR(20) NOT NULL,created_at DATETIME NOT NULL, INDEX contact_status (status,created_at)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE portfolio_opportunity (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,company VARCHAR(150) NOT NULL,role VARCHAR(200) NOT NULL,status VARCHAR(20) NOT NULL,notes TEXT NOT NULL,revision INT NOT NULL DEFAULT 1,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL, INDEX opportunity_status (status,updated_at)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE portfolio_opportunity_event (id BIGINT AUTO_INCREMENT PRIMARY KEY, opportunity_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, status VARCHAR(20) NOT NULL, actor_id INT NOT NULL, created_at DATETIME NOT NULL, CONSTRAINT opportunity_event_fk FOREIGN KEY(opportunity_id) REFERENCES portfolio_opportunity(id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE portfolio_cv_requests (day DATE NOT NULL, locale VARCHAR(2) NOT NULL, template VARCHAR(16) NOT NULL, requests BIGINT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY(day,locale,template))');
 }
 public function down(Schema $schema): void { foreach (['portfolio_cv_requests','portfolio_opportunity_event','portfolio_opportunity','portfolio_contact'] as $table) { $this->addSql('DROP TABLE '.$table); } }
}
