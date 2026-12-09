<?php
declare(strict_types=1);
namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210003000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add virtual media folders without changing published asset URLs';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE portfolio_media_folder (id CHAR(32) NOT NULL, parent_id CHAR(32) DEFAULT NULL, name VARCHAR(150) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(id), INDEX IDX_MEDIA_FOLDER_PARENT (parent_id), CONSTRAINT FK_MEDIA_FOLDER_PARENT FOREIGN KEY (parent_id) REFERENCES portfolio_media_folder (id) ON DELETE RESTRICT) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
        $this->addSql('ALTER TABLE portfolio_media ADD folder_id CHAR(32) DEFAULT NULL, ADD INDEX IDX_MEDIA_FOLDER (folder_id), ADD CONSTRAINT FK_MEDIA_FOLDER FOREIGN KEY (folder_id) REFERENCES portfolio_media_folder (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE portfolio_media DROP FOREIGN KEY FK_MEDIA_FOLDER, DROP INDEX IDX_MEDIA_FOLDER, DROP folder_id');
        $this->addSql('DROP TABLE portfolio_media_folder');
    }
}
