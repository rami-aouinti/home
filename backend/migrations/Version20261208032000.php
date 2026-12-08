<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208032000 extends AbstractMigration
{
 public function getDescription(): string { return 'Published profile contact and work preferences'; }
 public function isTransactional(): bool { return false; }
 public function up(Schema $schema): void
 {
  $this->addSql('ALTER TABLE portfolio_profile ADD contact_settings JSON DEFAULT NULL');
  $settings="JSON_OBJECT('email','rami.aouinti@gmail.com','phone','+4917635587613','showEmail',CAST('true' AS JSON),'showPhone',CAST('true' AS JSON),'linkedinUrl','','websiteUrl','','availability','unspecified','workModes',JSON_ARRAY())";
  $this->addSql('UPDATE portfolio_profile SET contact_settings='.$settings);
  $this->addSql("UPDATE portfolio_profile_draft SET payload=JSON_SET(payload,'$.contact',".$settings."),revision=revision+1,updated_at=UTC_TIMESTAMP()");
 }
 public function down(Schema $schema): void
 {
  $this->addSql("UPDATE portfolio_profile_draft SET payload=JSON_REMOVE(payload,'$.contact'),revision=revision+1");
  $this->addSql('ALTER TABLE portfolio_profile DROP contact_settings');
 }
}
