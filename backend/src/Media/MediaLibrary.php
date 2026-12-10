<?php
declare(strict_types=1);
namespace App\Media;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
final readonly class MediaLibrary
{
 private const TYPES=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
 public function __construct(private Connection $db, #[Autowire('%kernel.project_dir%/var/media')] private string $root) {}
 public function upload(UploadedFile $file,int $actor,?string $folder=null,?string $sourceId=null,?array $transformation=null): array
 {
  $this->assertFolder($folder);
  $parent=null;
  if ($sourceId!==null) {
   if (!preg_match('/^[a-f0-9]{32}$/D',$sourceId)) { throw new \InvalidArgumentException('Invalid source'); }
   $parent=$this->find($sourceId);
   if ($parent===null||$parent['width']===null) { throw new \InvalidArgumentException('Image source not found'); }
  }
  if (!$file->isValid()||$file->getSize()<1||$file->getSize()>10*1024*1024) { throw new \InvalidArgumentException('Invalid upload or file exceeds 10 MiB'); }
  $source=$file->getPathname(); $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($source);
  if (!isset(self::TYPES[$mime])) { throw new \InvalidArgumentException('Unsupported media type'); }
  if ($parent!==null&&!str_starts_with($mime,'image/')) { throw new \InvalidArgumentException('Image version required'); }
  $id=bin2hex(random_bytes(16)); $ext=self::TYPES[$mime]; $width=null; $height=null;
  if (!is_dir($this->root)&&!mkdir($this->root,0700,true)&&!is_dir($this->root)) { throw new \RuntimeException('Media storage unavailable'); }
  $path=$this->root.'/'.$id.'.'.$ext; $thumb=$this->root.'/'.$id.'-thumb.webp';
  try {
   if ($mime==='application/pdf') {
    if (file_get_contents($source,false,null,0,5)!=='%PDF-') { throw new \InvalidArgumentException('Invalid PDF'); }
    if (!copy($source,$path)) { throw new \RuntimeException('Media write failed'); }
   } else {
    $info=@getimagesize($source);
    if ($info===false||($info['mime']??null)!==$mime||$info[0]<1||$info[1]<1||$info[0]>5000||$info[1]>5000||$info[0]*$info[1]>8000000) { throw new \InvalidArgumentException('Invalid image or image dimensions too large'); }
    [$width,$height]=$info;
    $image=match($mime) {'image/jpeg'=>@imagecreatefromjpeg($source),'image/png'=>@imagecreatefrompng($source),'image/webp'=>@imagecreatefromwebp($source)};
    if ($image===false) { throw new \InvalidArgumentException('Image decode failed'); }
    try {
     imagealphablending($image,false); imagesavealpha($image,true);
     $ok=match($mime) {'image/jpeg'=>imagejpeg($image,$path,88),'image/png'=>imagepng($image,$path,6),'image/webp'=>imagewebp($image,$path,88)};
     if (!$ok) { throw new \RuntimeException('Image write failed'); }
     $ratio=min(1,480/max($width,$height)); $w=max(1,(int)round($width*$ratio)); $h=max(1,(int)round($height*$ratio));
     $small=imagecreatetruecolor($w,$h);
     try { imagealphablending($small,false); imagesavealpha($small,true); imagecopyresampled($small,$image,0,0,0,0,$w,$h,$width,$height); if (!imagewebp($small,$thumb,82)) { throw new \RuntimeException('Thumbnail write failed'); } }
     finally { imagedestroy($small); }
    } finally { imagedestroy($image); }
   }
   chmod($path,0600); if (is_file($thumb)) { chmod($thumb,0600); }
   $name=basename(str_replace('\\','/',$file->getClientOriginalName()));
   if (!preg_match('//u',$name)||strlen($name)>240||preg_match('/[\x00-\x1f\x7f]/',$name)) { $name='upload.'.$ext; }
   $this->db->insert('portfolio_media',['id'=>$id,'filename'=>$name,'mime'=>$mime,'size_bytes'=>filesize($path),'sha256'=>hash_file('sha256',$path),'alt_de'=>$parent['altDe']??'','alt_en'=>$parent['altEn']??'','width'=>$width,'height'=>$height,'published'=>0,'created_at'=>gmdate('Y-m-d H:i:s'),'actor_id'=>$actor,'folder_id'=>$folder,'source_asset_id'=>$sourceId,'root_asset_id'=>$parent===null?null:($parent['rootAssetId']??$sourceId),'transformation'=>$parent===null?null:json_encode($transformation??[],JSON_THROW_ON_ERROR)]);
  } catch (\Throwable $e) { if (is_file($path)) { unlink($path); } if (is_file($thumb)) { unlink($thumb); } throw $e; }
  return $this->find($id)??throw new \RuntimeException('Media metadata unavailable');
 }
 public function find(string $id): ?array
 {
  $row=$this->db->fetchAssociative('SELECT * FROM portfolio_media WHERE id=? AND deleted_at IS NULL',[$id]); return $row===false?null:$this->view($row);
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
  return array_map($this->view(...),$this->db->fetchAllAssociative('SELECT m.* FROM portfolio_media m WHERE '.implode(' AND ',$conditions) .' ORDER BY '.$order.($sort==='oldest'?',m.id ASC':',m.id DESC').' LIMIT 50 OFFSET '.(($page-1)*50),$params));
 }

 public function labels(): array
 {
  return $this->db->fetchAllAssociative('SELECT id,kind,name FROM portfolio_media_label ORDER BY kind,name,id');
 }
 public function createLabel(string $kind,string $name): array
 {
  if (!in_array($kind,['tag','collection'],true)) { throw new \InvalidArgumentException('Invalid label kind'); }
  $name=$this->safeName($name,100);
  $id=bin2hex(random_bytes(16));
  $this->db->executeStatement('INSERT INTO portfolio_media_label (id,kind,name) VALUES (?,?,?) ON DUPLICATE KEY UPDATE name=name',[$id,$kind,$name]);
  return $this->db->fetchAssociative('SELECT id,kind,name FROM portfolio_media_label WHERE kind=? AND name=?',[$kind,$name]);
 }
 public function assetLabels(string $id): ?array
 {
  if ($this->find($id)===null) { return null; }
  return $this->db->fetchAllAssociative('SELECT l.id,l.kind,l.name FROM portfolio_media_label l JOIN portfolio_media_label_link a ON a.label_id=l.id WHERE a.asset_id=? ORDER BY l.kind,l.name',[$id]);
 }
 public function replaceLabels(string $id,array $labels): array
 {
  if (count($labels)>30) { throw new \InvalidArgumentException('Maximum 30 labels'); }
  foreach ($labels as $label) { if (!is_string($label)||!preg_match('/^[a-f0-9]{32}$/D',$label)) { throw new \InvalidArgumentException('Invalid label'); } }
  $labels=array_values(array_unique($labels));sort($labels);
  return $this->db->transactional(function () use ($id,$labels): array {
   if (!$this->db->fetchOne('SELECT 1 FROM portfolio_media WHERE id=? AND deleted_at IS NULL FOR UPDATE',[$id])) { throw new \InvalidArgumentException('Asset not found'); }
   foreach ($labels as $label) { if (!$this->db->fetchOne('SELECT 1 FROM portfolio_media_label WHERE id=?',[$label])) { throw new \InvalidArgumentException('Label not found'); } }
   $this->db->delete('portfolio_media_label_link',['asset_id'=>$id]);
   foreach ($labels as $label) { $this->db->insert('portfolio_media_label_link',['asset_id'=>$id,'label_id'=>$label]); }
   return $this->assetLabels($id)??[];
  });
 }
 public function favorite(string $id,bool $favorite): ?array
 {
  $this->db->executeStatement('UPDATE portfolio_media SET favorite=? WHERE id=? AND deleted_at IS NULL',[(int)$favorite,$id]);
  return $this->find($id);
 }
 public function statistics(): array
 {
  $row=$this->db->fetchAssociative('SELECT COUNT(*) AS total,COALESCE(SUM(size_bytes),0) AS bytes,COALESCE(SUM(published),0) AS published,COALESCE(SUM(favorite),0) AS favorites FROM portfolio_media WHERE deleted_at IS NULL');
  $trash=$this->db->fetchAssociative('SELECT COUNT(*) AS total,COALESCE(SUM(size_bytes),0) AS bytes FROM portfolio_media WHERE deleted_at IS NOT NULL');
  $duplicates=$this->db->fetchOne('SELECT COALESCE(SUM(n-1),0) FROM (SELECT COUNT(*) n FROM portfolio_media WHERE deleted_at IS NULL GROUP BY sha256 HAVING COUNT(*)>1) d');
  return ['total'=>(int)$row['total'],'bytes'=>(int)$row['bytes'],'published'=>(int)$row['published'],'favorites'=>(int)$row['favorites'],'trashCount'=>(int)$trash['total'],'trashBytes'=>(int)$trash['bytes'],'duplicateCopies'=>(int)$duplicates,'folders'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM portfolio_media_folder')];
 }
 private function view(array $row): array
 {
  $id=$row['id']; $ext=self::TYPES[$row['mime']]; $public=(bool)$row['published'];
  return ['id'=>$id,'favorite'=>(bool)($row['favorite']??false),'sourceAssetId'=>$row['source_asset_id']??null,'rootAssetId'=>$row['root_asset_id']??null,'transformation'=>isset($row['transformation'])?json_decode($row['transformation'],true,16,JSON_THROW_ON_ERROR):null,'deletedAt'=>$row['deleted_at']??null,'folderId'=>$row['folder_id']??null,'filename'=>$row['filename'],'mime'=>$row['mime'],'sizeBytes'=>(int)$row['size_bytes'],'sha256'=>$row['sha256'],'width'=>$row['width']===null?null:(int)$row['width'],'height'=>$row['height']===null?null:(int)$row['height'],'altDe'=>$row['alt_de'],'altEn'=>$row['alt_en'],'published'=>$public,'createdAt'=>$row['created_at'],'privateUrl'=>'/api/v1/admin/media/'.$id.'/file','publicUrl'=>$public?'/api/v1/media/'.$id.'.'.$ext:null,'thumbnailUrl'=>$row['width']===null?null:'/api/v1/admin/media/'.$id.'/thumbnail'];
 }
 public function update(string $id,array $data): ?array
 {
  if ($this->find($id)===null) { return null; }
  foreach (['altDe','altEn'] as $field) { if (!is_string($data[$field]??null)||strlen($data[$field])>250) { throw new \InvalidArgumentException('Invalid alt text'); } }
  if (!is_bool($data['published']??null)) { throw new \InvalidArgumentException('Publication flag required'); }
  $this->db->executeStatement('UPDATE portfolio_media SET alt_de=?,alt_en=?,published=? WHERE id=? AND deleted_at IS NULL',[trim($data['altDe']),trim($data['altEn']),(int)$data['published'],$id]);
  return $this->find($id);
 }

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
  $name=$this->safeName($name,150);
  $this->assertFolder($parent);
  $id=bin2hex(random_bytes(16));
  $this->db->insert('portfolio_media_folder',['id'=>$id,'parent_id'=>$parent,'name'=>$name,'created_at'=>gmdate('Y-m-d H:i:s')]);
  return ['id'=>$id,'parentId'=>$parent,'name'=>$name];
 }
 public function moveAsset(string $id,?string $folder): ?array
 {
  $this->assertFolder($folder);
  if ($this->find($id)===null) { return null; }
  $this->db->executeStatement('UPDATE portfolio_media SET folder_id=? WHERE id=? AND deleted_at IS NULL',[$folder,$id]);
  return $this->find($id);
 }

 private function safeName(string $name,int $limit): string
 {
  $name=trim($name);
  if ($name===''||strlen($name)>$limit||!preg_match('//u',$name)||preg_match('/[\x00-\x1f\x7f]/',$name)||str_contains($name,'/')||str_contains($name,'\\')||in_array($name,['.','..'],true)) { throw new \InvalidArgumentException('Invalid name'); }
  return $name;
 }
 public function renameAsset(string $id,string $name): ?array
 {
  $name=$this->safeName($name,240);
  $item=$this->find($id);
  if ($item===null) { return null; }
  $ext=self::TYPES[$item['mime']];
  $given=strtolower(pathinfo($name,PATHINFO_EXTENSION));
  if ($given!==$ext&&!($ext==='jpg'&&$given==='jpeg')) { throw new \InvalidArgumentException('Keep the original file extension'); }
  $this->db->executeStatement('UPDATE portfolio_media SET filename=? WHERE id=? AND deleted_at IS NULL',[$name,$id]);
  return $this->find($id);
 }
 public function editFolder(string $id,string $name,?string $parent): array
 {
  $name=$this->safeName($name,150);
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
 public function moveAssets(array $ids,?string $folder): int
 {
  if (count($ids)<1||count($ids)>50) { throw new \InvalidArgumentException('Select 1 to 50 files'); }
  foreach ($ids as $id) { if (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)) { throw new \InvalidArgumentException('Invalid asset ID'); } }
  $ids=array_values(array_unique($ids));sort($ids);
  return $this->db->transactional(function () use ($ids,$folder): int {
   $this->assertFolder($folder);
   foreach ($ids as $id) {
    if (!$this->db->fetchOne('SELECT 1 FROM portfolio_media WHERE id=? AND deleted_at IS NULL FOR UPDATE',[$id])) { throw new \InvalidArgumentException('Asset not found'); }
    $this->db->update('portfolio_media',['folder_id'=>$folder],['id'=>$id]);
   }
   return count($ids);
  });
 }

 public function trashAssets(array $ids,bool $restore=false): int
 {
  if (count($ids)<1||count($ids)>50) { throw new \InvalidArgumentException('Select 1 to 50 files'); }
  foreach ($ids as $id) { if (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)) { throw new \InvalidArgumentException('Invalid asset ID'); } }
  $ids=array_values(array_unique($ids));sort($ids);
  return $this->db->transactional(function () use ($ids,$restore): int {
   foreach ($ids as $id) {
    $row=$this->db->fetchAssociative('SELECT published,deleted_at FROM portfolio_media WHERE id=? FOR UPDATE',[$id]);
    if ($row===false||($restore?($row['deleted_at']===null):($row['deleted_at']!==null||(bool)$row['published']))) { throw new \InvalidArgumentException('Only private active files can be trashed; only trashed files can be restored'); }
    $this->db->update('portfolio_media',['deleted_at'=>$restore?null:gmdate('Y-m-d H:i:s')],['id'=>$id]);
   }
   return count($ids);
  });
 }

 public function copyAssets(array $ids,?string $folder,int $actor): int
 {
  if (count($ids)<1||count($ids)>10) { throw new \InvalidArgumentException('Select 1 to 10 files'); }
  foreach ($ids as $id) { if (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)) { throw new \InvalidArgumentException('Invalid asset ID'); } }
  $ids=array_values(array_unique($ids));sort($ids);$created=[];
  try {
   return $this->db->transactional(function () use ($ids,$folder,$actor,&$created): int {
    $this->assertFolder($folder);
    foreach ($ids as $id) {
     $row=$this->db->fetchAssociative('SELECT * FROM portfolio_media WHERE id=? AND deleted_at IS NULL FOR UPDATE',[$id]);
     if ($row===false) { throw new \InvalidArgumentException('Asset not found'); }
     $new=bin2hex(random_bytes(16));$ext=self::TYPES[$row['mime']];
     $suffixes=['.'.$ext];if ($row['width']!==null) { $suffixes[]='-thumb.webp'; }
     foreach ($suffixes as $suffix) {
      $dest=$this->root.'/'.$new.$suffix;$created[]=$dest;
      if (!copy($this->root.'/'.$id.$suffix,$dest)||!chmod($dest,0600)) { throw new \RuntimeException('Media copy failed'); }
     }
     $name=pathinfo($row['filename'],PATHINFO_FILENAME).'-copy.'.$ext;
     if (strlen($name)>240) { $name='copy-'.$new.'.'.$ext; }
     $this->db->insert('portfolio_media',['id'=>$new,'filename'=>$name,'mime'=>$row['mime'],'size_bytes'=>$row['size_bytes'],'sha256'=>$row['sha256'],'alt_de'=>$row['alt_de'],'alt_en'=>$row['alt_en'],'width'=>$row['width'],'height'=>$row['height'],'published'=>0,'created_at'=>gmdate('Y-m-d H:i:s'),'actor_id'=>$actor,'folder_id'=>$folder,'source_asset_id'=>$id,'root_asset_id'=>$row['root_asset_id']??$id,'transformation'=>json_encode(['operation'=>'copy'],JSON_THROW_ON_ERROR)]);
    }
    return count($ids);
   });
  } catch (\Throwable $e) { foreach ($created as $path) { if (is_file($path)) { unlink($path); } } throw $e; }
 }

 public function versions(string $id,int $page=1): ?array
 {
  $item=$this->find($id);
  if ($item===null) { return null; }
  $root=$item['rootAssetId']??$id;
  $rows=$this->db->fetchAllAssociative('SELECT * FROM portfolio_media WHERE (id=? OR root_asset_id=?) AND deleted_at IS NULL ORDER BY created_at ASC,id ASC LIMIT 51 OFFSET '.(($page-1)*50),[$root,$root]);
  return ['rootId'=>$root,'items'=>array_map($this->view(...),array_slice($rows,0,50)),'hasMore'=>count($rows)>50,'page'=>$page];
 }

 public function integrity(int $page=1): array
 {
  $page=max(1,min(1000,$page));
  $rows=$this->db->fetchAllAssociative('SELECT id,filename,mime,width,size_bytes,sha256,deleted_at FROM portfolio_media ORDER BY id LIMIT 11 OFFSET '.(($page-1)*10));
  $items=[];
  foreach (array_slice($rows,0,10) as $row) {
   $id=$row['id'];$ext=self::TYPES[$row['mime']]??null;$issues=[];
   if ($ext===null||!preg_match('/^[a-f0-9]{32}$/D',$id)) { $issues[]='invalid_metadata'; }
   else {
    $path=$this->root.'/'.$id.'.'.$ext;
    if (!is_file($path)||is_link($path)||!is_readable($path)) { $issues[]='original_unavailable'; }
    else {
     if (filesize($path)!==(int)$row['size_bytes']) { $issues[]='size_mismatch'; }
     $hash=hash_file('sha256',$path);
     if ($hash===false||!hash_equals($row['sha256'],$hash)) { $issues[]='checksum_mismatch'; }
    }
    if ($row['width']!==null) {
     $thumb=$this->root.'/'.$id.'-thumb.webp';
     if (!is_file($thumb)||is_link($thumb)||!is_readable($thumb)) { $issues[]='thumbnail_unavailable'; }
    }
   }
   $items[]=['id'=>$id,'filename'=>$row['filename'],'trashed'=>$row['deleted_at']!==null,'ok'=>$issues===[],'issues'=>$issues];
  }
  return ['page'=>$page,'hasMore'=>count($rows)>10,'items'=>$items];
 }
 public function file(string $id,bool $public=false,?string $extension=null,bool $thumbnail=false): ?array
 {
  if (!preg_match('/^[a-f0-9]{32}$/D',$id)) { return null; }
  // Binary delivery does not need labels, transformation JSON or presentation metadata.
  $row=$this->db->fetchAssociative('SELECT mime,width,sha256 FROM portfolio_media WHERE id=? AND deleted_at IS NULL'.($public?' AND published=1':''),[$id]);
  if ($row===false) { return null; }
  $ext=self::TYPES[$row['mime']]??null;
  if ($ext===null||($extension!==null&&$extension!==$ext)||($thumbnail&&$row['width']===null)) { return null; }
  $path=$this->root.'/'.$id.($thumbnail?'-thumb.webp':'.'.$ext);
  return is_file($path)&&!is_link($path)&&is_readable($path)?['path'=>$path,'etag'=>$row['sha256'],'mime'=>$thumbnail?'image/webp':$row['mime'],'filename'=>$id.'.'.($thumbnail?'webp':$ext)]:null;
 }
}
