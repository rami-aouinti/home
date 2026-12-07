<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261207223000 extends AbstractMigration
{
 public function getDescription(): string { return 'Create multilingual public portfolio profile'; }
 public function up(Schema $schema): void
 {
  $this->addSql('CREATE TABLE portfolio_profile (locale VARCHAR(2) NOT NULL PRIMARY KEY, name VARCHAR(150) NOT NULL, headline VARCHAR(200) NOT NULL, summary TEXT NOT NULL, portrait_url VARCHAR(255) NOT NULL, resume_url VARCHAR(255) NOT NULL, github_url VARCHAR(255) NOT NULL, published TINYINT(1) NOT NULL DEFAULT 0) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  foreach (['de'=>'Ich entwickle skalierbare Backend-Systeme, robuste Schnittstellen und integrierte E-Commerce-Lösungen.','en'=>'I build scalable backend systems, robust APIs and integrated e-commerce solutions.'] as $locale=>$summary) {
   $this->addSql('INSERT INTO portfolio_profile (locale,name,headline,summary,portrait_url,resume_url,github_url,published) VALUES (?,?,?,?,?,?,?,1)',[$locale,'Rami Aouinti','PHP Backend Developer',$summary,'/photo.jpg','/Rami-Resume.pdf','https://github.com/rami-aouinti']);
  }
 }
 public function down(Schema $schema): void { $this->addSql('DROP TABLE portfolio_profile'); }
}
