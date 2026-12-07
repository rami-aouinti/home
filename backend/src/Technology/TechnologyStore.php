<?php
declare(strict_types=1);
namespace App\Technology;
use Doctrine\DBAL\Connection;
final readonly class TechnologyStore
{
 public function __construct(private Connection $db) {}
 public function read(string $locale,bool $admin=false): ?array
 {
  $row=$this->db->fetchAssociative('SELECT draft,published,revision,published_revision,updated_at FROM portfolio_technology WHERE locale=?',[$locale]);
  if ($row===false) { return null; }
  $data=json_decode($row[$admin?'draft':'published'],true,512,JSON_THROW_ON_ERROR);
  if (!$admin) {
   $data['categories']=array_values(array_filter($data['categories'],static fn(array $category): bool => $category['visible']));
   foreach ($data['categories'] as &$category) { $category['technologies']=array_values(array_filter($category['technologies'],static fn(array $item): bool => $item['visible'])); }
   unset($category);
   return ['locale'=>$locale,'revision'=>(int)$row['published_revision'],'technology'=>$data];
  }
  return ['locale'=>$locale,'revision'=>(int)$row['revision'],'publishedRevision'=>(int)$row['published_revision'],'updatedAt'=>$row['updated_at'],'technology'=>$data];
 }
 public function save(string $locale,int $revision,array $technology,int $actor): bool
 {
  return $this->db->transactional(function () use ($locale,$revision,$technology,$actor): bool {
   $changed=$this->db->executeStatement('UPDATE portfolio_technology SET draft=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE locale=? AND revision=?',[json_encode($technology,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$locale,$revision]);
   if ($changed!==1) { return false; }
   $this->audit($locale,$revision+1,'save',$actor); return true;
  });
 }
 public function publish(string $locale,int $revision,int $actor): bool
 {
  return $this->db->transactional(function () use ($locale,$revision,$actor): bool {
   $current=$this->db->fetchOne('SELECT revision FROM portfolio_technology WHERE locale=? FOR UPDATE',[$locale]);
   if ($current===false||(int)$current!==$revision) { return false; }
   $this->db->executeStatement('UPDATE portfolio_technology SET published=draft,published_revision=revision WHERE locale=?',[$locale]);
   $this->audit($locale,$revision,'publish',$actor); return true;
  });
 }
 private function audit(string $locale,int $revision,string $action,int $actor): void
 {
  $this->db->insert('portfolio_technology_audit',['locale'=>$locale,'revision'=>$revision,'action'=>$action,'actor_id'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s')]);
 }
 public function history(string $locale): array
 {
  return $this->db->fetchAllAssociative('SELECT revision,action,actor_id,created_at FROM portfolio_technology_audit WHERE locale=? ORDER BY id DESC LIMIT 50',[$locale]);
 }
}
