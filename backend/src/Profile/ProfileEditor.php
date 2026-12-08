<?php
declare(strict_types=1);
namespace App\Profile;
use Doctrine\DBAL\Connection;
final readonly class ProfileEditor
{
 public function __construct(private Connection $db) {}
 public function draft(string $locale): ?array
 {
  $row=$this->db->fetchAssociative('SELECT payload,revision,updated_at FROM portfolio_profile_draft WHERE locale=?',[$locale]);
  if ($row===false) { return null; }
  return ['locale'=>$locale,'revision'=>(int)$row['revision'],'updatedAt'=>$row['updated_at'],'profile'=>json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR)];
 }
 public function save(string $locale,int $revision,array $profile,int $actor): bool
 {
  return $this->db->transactional(function () use ($locale,$revision,$profile,$actor): bool {
   $count=$this->db->executeStatement('UPDATE portfolio_profile_draft SET payload=?,revision=revision+1,updated_at=UTC_TIMESTAMP(),updated_by=? WHERE locale=? AND revision=?',[json_encode($profile,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$actor,$locale,$revision]);
   if ($count!==1) { return false; }
   $this->audit($locale,$revision+1,'save',$actor);
   return true;
  });
 }
 public function publish(string $locale,int $revision,int $actor): bool
 {
  return $this->db->transactional(function () use ($locale,$revision,$actor): bool {
   $row=$this->db->fetchAssociative('SELECT payload,revision FROM portfolio_profile_draft WHERE locale=? FOR UPDATE',[$locale]);
   if ($row===false||(int)$row['revision']!==$revision) { return false; }
   $p=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
   $this->db->update('portfolio_profile',['name'=>$p['name'],'headline'=>$p['headline'],'summary'=>$p['summary'],'portrait_url'=>$p['portraitUrl'],'resume_url'=>$p['resumeUrl'],'github_url'=>$p['githubUrl'],'contact_settings'=>json_encode(ContactSettings::normalize($p['contact']??[]),JSON_THROW_ON_ERROR),'published'=>1],['locale'=>$locale]);
   $this->audit($locale,$revision,'publish',$actor);
   return true;
  });
 }
 private function audit(string $locale,int $revision,string $action,int $actor): void
 {
  $this->db->insert('portfolio_profile_audit',['locale'=>$locale,'revision'=>$revision,'action'=>$action,'actor_id'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s')]);
 }
 public function history(string $locale): array
 {
  return $this->db->fetchAllAssociative('SELECT revision,action,actor_id,created_at FROM portfolio_profile_audit WHERE locale=? ORDER BY id DESC LIMIT 50',[$locale]);
 }
}
