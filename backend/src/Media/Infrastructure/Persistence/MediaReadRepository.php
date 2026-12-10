<?php
declare(strict_types=1);
namespace App\Media\Infrastructure\Persistence;

use Doctrine\DBAL\Connection;

final readonly class MediaReadRepository
{
 public function __construct(private Connection $db) {}
 public function findActive(string $id): ?array
 {
  $row=$this->db->fetchAssociative('SELECT * FROM portfolio_media WHERE id=? AND deleted_at IS NULL',[$id]);
  return $row===false?null:$row;
 }
 public function list(int $page,?string $folder=null,bool $scoped=false,bool $trash=false,string $query='',string $sort='recent',string $filter='all',bool $favorites=false,bool $duplicates=false,?string $label=null,bool $publishedOnly=false,bool $recentOnly=false): array
 {
  $conditions=[$trash?'m.deleted_at IS NOT NULL':'m.deleted_at IS NULL'];$params=[];
  if (!$trash&&$scoped) { $conditions[]=$folder===null?'m.folder_id IS NULL':'m.folder_id=?';if ($folder!==null) { $params[]=$folder; } }
  if ($query!=='') { $conditions[]="(m.filename LIKE ? ESCAPE '!' OR m.alt_de LIKE ? ESCAPE '!' OR m.alt_en LIKE ? ESCAPE '!')";$pattern='%'.strtr($query,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';array_push($params,$pattern,$pattern,$pattern); }
  $condition=match($filter) {'images'=>"m.mime LIKE 'image/%'",'pdf'=>"m.mime='application/pdf'",'private'=>'m.published=0','public'=>'m.published=1',default=>null};
  if ($condition!==null) { $conditions[]=$condition; }
  if ($favorites) { $conditions[]='m.favorite=1'; }
  if ($duplicates) { $conditions[]='EXISTS (SELECT 1 FROM portfolio_media d WHERE d.sha256=m.sha256 AND d.id<>m.id AND d.deleted_at IS NULL)'; }
  if ($label!==null) { $conditions[]='EXISTS (SELECT 1 FROM portfolio_media_label_link l WHERE l.asset_id=m.id AND l.label_id=?)';$params[]=$label; }
  if ($publishedOnly) { $conditions[]='m.published=1'; }
  if ($recentOnly) { $conditions[]='m.created_at>=?';$params[]=gmdate('Y-m-d H:i:s',time()-30*86400); }
  $order=match($sort) {'name'=>'m.filename ASC','oldest'=>'m.created_at ASC','size'=>'m.size_bytes DESC','format'=>'m.mime ASC,m.filename ASC',default=>'m.created_at DESC'};
  return $this->db->fetchAllAssociative('SELECT m.* FROM portfolio_media m WHERE '.implode(' AND ',$conditions) .' ORDER BY '.$order.($sort==='oldest'?',m.id ASC':',m.id DESC').' LIMIT 50 OFFSET '.(($page-1)*50),$params);
 }


 public function statistics(): array
 {
  $row=$this->db->fetchAssociative('SELECT COUNT(*) AS total,COALESCE(SUM(size_bytes),0) AS bytes,COALESCE(SUM(published),0) AS published,COALESCE(SUM(favorite),0) AS favorites FROM portfolio_media WHERE deleted_at IS NULL');
  $trash=$this->db->fetchAssociative('SELECT COUNT(*) AS total,COALESCE(SUM(size_bytes),0) AS bytes FROM portfolio_media WHERE deleted_at IS NOT NULL');
  $duplicates=$this->db->fetchOne('SELECT COALESCE(SUM(n-1),0) FROM (SELECT COUNT(*) n FROM portfolio_media WHERE deleted_at IS NULL GROUP BY sha256 HAVING COUNT(*)>1) d');
  return ['total'=>(int)$row['total'],'bytes'=>(int)$row['bytes'],'published'=>(int)$row['published'],'favorites'=>(int)$row['favorites'],'trashCount'=>(int)$trash['total'],'trashBytes'=>(int)$trash['bytes'],'duplicateCopies'=>(int)$duplicates,'folders'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM portfolio_media_folder')];
 }

 public function binaryMetadata(string $id,bool $public): ?array
 {
  $row=$this->db->fetchAssociative('SELECT mime,width,sha256 FROM portfolio_media WHERE id=? AND deleted_at IS NULL'.($public?' AND published=1':''),[$id]);
  return $row===false?null:$row;
 }
 public function versionRows(string $root,int $page): array
 {
  return $this->db->fetchAllAssociative('SELECT * FROM portfolio_media WHERE (id=? OR root_asset_id=?) AND deleted_at IS NULL ORDER BY created_at ASC,id ASC LIMIT 51 OFFSET '.((max(1,$page)-1)*50),[$root,$root]);
 }
 public function integrityRows(int $page): array
 {
  return $this->db->fetchAllAssociative('SELECT id,filename,mime,width,size_bytes,sha256,deleted_at FROM portfolio_media ORDER BY id LIMIT 11 OFFSET '.((max(1,min(1000,$page))-1)*10));
 }
}
