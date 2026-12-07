<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261207225000 extends AbstractMigration
{
 public function getDescription(): string { return 'Versioned bilingual translation collections'; }
 public function up(Schema $schema): void
 {
  $this->addSql('CREATE TABLE portfolio_translation (locale VARCHAR(2) NOT NULL PRIMARY KEY, draft JSON NOT NULL, published JSON NOT NULL, revision INT NOT NULL DEFAULT 1, published_revision INT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL)');
  $this->addSql('CREATE TABLE portfolio_translation_audit (id BIGINT AUTO_INCREMENT PRIMARY KEY, locale VARCHAR(2) NOT NULL, revision INT NOT NULL, action VARCHAR(16) NOT NULL, actor_id INT NOT NULL, created_at DATETIME NOT NULL, INDEX translation_audit_locale (locale,id))');
  $seed=json_decode(file_get_contents(__DIR__.'/translation-seed.json'),true,512,JSON_THROW_ON_ERROR);
  foreach ($seed as $locale=>$data) {
   $json=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
   $this->addSql('INSERT INTO portfolio_translation (locale,draft,published,updated_at) VALUES (?,?,?,UTC_TIMESTAMP())',[$locale,$json,$json]);
  }
 }
 public function down(Schema $schema): void { $this->addSql('DROP TABLE portfolio_translation_audit'); $this->addSql('DROP TABLE portfolio_translation'); }
}
