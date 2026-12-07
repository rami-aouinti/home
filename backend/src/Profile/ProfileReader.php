<?php
declare(strict_types=1);
namespace App\Profile;
use Doctrine\DBAL\Connection;
final readonly class ProfileReader
{
 public function __construct(private Connection $db) {}
 public function find(string $locale): ?array
 {
  $row=$this->db->fetchAssociative('SELECT name, headline, summary, portrait_url, resume_url, github_url FROM portfolio_profile WHERE locale = ? AND published = 1', [$locale]);
  if ($row === false) { return null; }
  return ['name'=>$row['name'],'headline'=>$row['headline'],'summary'=>$row['summary'],'portraitUrl'=>$row['portrait_url'],'resumeUrl'=>$row['resume_url'],'githubUrl'=>$row['github_url'],'locale'=>$locale];
 }
}
