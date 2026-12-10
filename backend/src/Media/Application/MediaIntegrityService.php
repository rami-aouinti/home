<?php
declare(strict_types=1);
namespace App\Media\Application;

use App\Media\Infrastructure\MediaStorage;
use Doctrine\DBAL\Connection;

final readonly class MediaIntegrityService
{
 public function __construct(private Connection $db,private MediaStorage $storage) {}
 public function integrity(int $page=1): array
 {
  $page=max(1,min(1000,$page));
  $rows=$this->db->fetchAllAssociative('SELECT id,filename,mime,width,size_bytes,sha256,deleted_at FROM portfolio_media ORDER BY id LIMIT 11 OFFSET '.(($page-1)*10));
  $items=[];
  foreach (array_slice($rows,0,10) as $row) {
   $id=$row['id'];$ext=MediaStorage::TYPES[$row['mime']]??null;$issues=[];
   if ($ext===null||!preg_match('/^[a-f0-9]{32}$/D',$id)) { $issues[]='invalid_metadata'; }
   else {
    $path=$this->storage->path($id,'.'.$ext);
    if (!$this->storage->readable($path)) { $issues[]='original_unavailable'; }
    else {
     if (filesize($path)!==(int)$row['size_bytes']) { $issues[]='size_mismatch'; }
     $hash=hash_file('sha256',$path);
     if ($hash===false||!hash_equals($row['sha256'],$hash)) { $issues[]='checksum_mismatch'; }
    }
    if ($row['width']!==null) {
     $thumb=$this->storage->path($id,'-thumb.webp');
     if (!$this->storage->readable($thumb)) { $issues[]='thumbnail_unavailable'; }
    }
   }
   $items[]=['id'=>$id,'filename'=>$row['filename'],'trashed'=>$row['deleted_at']!==null,'ok'=>$issues===[],'issues'=>$issues];
  }
  return ['page'=>$page,'hasMore'=>count($rows)>10,'items'=>$items];
 }

}
