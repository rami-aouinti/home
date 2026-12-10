<?php
declare(strict_types=1);
namespace App\Media\Application;
use Doctrine\DBAL\Connection;
use App\Media\Domain\MediaName;
final readonly class MediaFolderService
{
 public function __construct(private Connection $db) {}
 public function assertFolder(?string $id): void
 {
  if ($id!==null&&(!preg_match('/^[a-f0-9]{32}$/D',$id)||!$this->db->fetchOne('SELECT 1 FROM portfolio_media_folder WHERE id=?',[$id]))) { throw new \InvalidArgumentException('Folder not found'); }
 }
 public function folders(): array
 {
  return $this->db->fetchAllAssociative('SELECT id,parent_id AS parentId,name FROM portfolio_media_folder ORDER BY name,id');
 }
 public function createFolder(string $name,?string $parent): array
 {
  $name=MediaName::validate($name,150);
  $this->assertFolder($parent);
  $id=bin2hex(random_bytes(16));
  $this->db->insert('portfolio_media_folder',['id'=>$id,'parent_id'=>$parent,'name'=>$name,'created_at'=>gmdate('Y-m-d H:i:s')]);
  return ['id'=>$id,'parentId'=>$parent,'name'=>$name];
 }
 public function editFolder(string $id,string $name,?string $parent): array
 {
  $name=MediaName::validate($name,150);
  return $this->db->transactional(function () use ($id,$name,$parent): array {
   // Serialize tree edits; lock rows in a deterministic order before checking ancestry.
   $rows=$this->db->fetchAllAssociative('SELECT id,parent_id FROM portfolio_media_folder ORDER BY id FOR UPDATE');
   $parents=[];foreach ($rows as $row) { $parents[$row['id']]=$row['parent_id']; }
   if (!array_key_exists($id,$parents)||($parent!==null&&!array_key_exists($parent,$parents))) { throw new \InvalidArgumentException('Folder not found'); }
   $seen=[];$cursor=$parent;
   while ($cursor!==null) {
    if ($cursor===$id||isset($seen[$cursor])||!array_key_exists($cursor,$parents)) { throw new \InvalidArgumentException('Invalid folder hierarchy'); }
    $seen[$cursor]=true;$cursor=$parents[$cursor];
   }
   $this->db->update('portfolio_media_folder',['name'=>$name,'parent_id'=>$parent],['id'=>$id]);
   return ['id'=>$id,'name'=>$name,'parentId'=>$parent];
  });
 }
}
