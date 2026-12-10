<?php
declare(strict_types=1);
namespace App\Media;
use App\Media\Application\MediaFolderService;
use App\Media\Application\MediaLabelService;
use App\Media\Application\MediaVersionService;
use App\Media\Infrastructure\Persistence\MediaWriteRepository;
use App\Media\Application\MediaIntegrityService;
use App\Media\Infrastructure\MediaStorage;
use App\Media\Infrastructure\MediaImageProcessor;
use App\Media\Domain\MediaName;
use App\Media\Infrastructure\Persistence\MediaReadRepository;
use Symfony\Component\HttpFoundation\File\UploadedFile;
final readonly class MediaLibrary
{
 private const TYPES=MediaStorage::TYPES;
 public function __construct(private MediaWriteRepository $writes, private MediaStorage $storage, private MediaIntegrityService $integrityService, private MediaImageProcessor $imageProcessor, private MediaReadRepository $reads, private MediaFolderService $foldersService, private MediaLabelService $labelsService, private MediaVersionService $versionsService) {}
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
  $this->storage->ensureRoot();
  $path=$this->storage->path($id,'.'.$ext); $thumb=$this->storage->path($id,'-thumb.webp');
  try {
   if ($mime==='application/pdf') {
    if (file_get_contents($source,false,null,0,5)!=='%PDF-') { throw new \InvalidArgumentException('Invalid PDF'); }
    if (!copy($source,$path)) { throw new \RuntimeException('Media write failed'); }
   } else {
    [$width,$height]=$this->imageProcessor->process($source,$mime,$path,$thumb);
   }
   chmod($path,0600); if (is_file($thumb)) { chmod($thumb,0600); }
   $name=basename(str_replace('\\','/',$file->getClientOriginalName()));
   if (!preg_match('//u',$name)||strlen($name)>240||preg_match('/[\x00-\x1f\x7f]/',$name)) { $name='upload.'.$ext; }
   $this->writes->insert(['id'=>$id,'filename'=>$name,'mime'=>$mime,'size_bytes'=>filesize($path),'sha256'=>hash_file('sha256',$path),'alt_de'=>$parent['altDe']??'','alt_en'=>$parent['altEn']??'','width'=>$width,'height'=>$height,'published'=>0,'created_at'=>gmdate('Y-m-d H:i:s'),'actor_id'=>$actor,'folder_id'=>$folder,'source_asset_id'=>$sourceId,'root_asset_id'=>$parent===null?null:($parent['rootAssetId']??$sourceId),'transformation'=>$parent===null?null:json_encode($transformation??[],JSON_THROW_ON_ERROR)]);
  } catch (\Throwable $e) { if (is_file($path)) { unlink($path); } if (is_file($thumb)) { unlink($thumb); } throw $e; }
  return $this->find($id)??throw new \RuntimeException('Media metadata unavailable');
 }
 public function find(string $id): ?array
 {
  $row=$this->reads->findActive($id); return $row===null?null:$this->view($row);
 }
 public function list(int $page,?string $folder=null,bool $scoped=false,bool $trash=false,string $query='',string $sort='recent',string $filter='all',bool $favorites=false,bool $duplicates=false,?string $label=null,bool $publishedOnly=false,bool $recentOnly=false): array
 {
  return array_map($this->view(...),$this->reads->list($page,$folder,$scoped,$trash,$query,$sort,$filter,$favorites,$duplicates,$label,$publishedOnly,$recentOnly));
 }

 public function labels(): array { return $this->labelsService->labels(); }
 public function createLabel(string $kind,string $name): array { return $this->labelsService->createLabel($kind,$name); }
 public function assetLabels(string $id): ?array { return $this->labelsService->assetLabels($id); }
 public function replaceLabels(string $id,array $labels): array { return $this->labelsService->replaceLabels($id,$labels); }
 public function favorite(string $id,bool $favorite): ?array
 {
  $this->writes->updateActive($id,['favorite'=>(int)$favorite]);
  return $this->find($id);
 }
 public function statistics(): array
 {
  return $this->reads->statistics();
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
  $this->writes->updateActive($id,['alt_de'=>trim($data['altDe']),'alt_en'=>trim($data['altEn']),'published'=>(int)$data['published']]);
  return $this->find($id);
 }

 public function assertFolder(?string $id): void { $this->foldersService->assertFolder($id); }
 public function folders(): array { return $this->foldersService->folders(); }
 public function createFolder(string $name,?string $parent): array { return $this->foldersService->createFolder($name,$parent); }
 public function moveAsset(string $id,?string $folder): ?array
 {
  $this->assertFolder($folder);
  if ($this->find($id)===null) { return null; }
  $this->writes->updateActive($id,['folder_id'=>$folder]);
  return $this->find($id);
 }

 public function renameAsset(string $id,string $name): ?array
 {
  $name=MediaName::validate($name,240);
  $item=$this->find($id);
  if ($item===null) { return null; }
  $ext=self::TYPES[$item['mime']];
  $given=strtolower(pathinfo($name,PATHINFO_EXTENSION));
  if ($given!==$ext&&!($ext==='jpg'&&$given==='jpeg')) { throw new \InvalidArgumentException('Keep the original file extension'); }
  $this->writes->updateActive($id,['filename'=>$name]);
  return $this->find($id);
 }
 public function editFolder(string $id,string $name,?string $parent): array { return $this->foldersService->editFolder($id,$name,$parent); }
 public function moveAssets(array $ids,?string $folder): int
 {
  if (count($ids)<1||count($ids)>50) { throw new \InvalidArgumentException('Select 1 to 50 files'); }
  foreach ($ids as $id) { if (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)) { throw new \InvalidArgumentException('Invalid asset ID'); } }
  $ids=array_values(array_unique($ids));sort($ids);
  return $this->writes->transaction(function () use ($ids,$folder): int {
   $this->assertFolder($folder);
   foreach ($ids as $id) {
    if ($this->writes->lockActive($id)===null) { throw new \InvalidArgumentException('Asset not found'); }
    $this->writes->moveLocked($id,$folder);
   }
   return count($ids);
  });
 }

 public function trashAssets(array $ids,bool $restore=false): int
 {
  if (count($ids)<1||count($ids)>50) { throw new \InvalidArgumentException('Select 1 to 50 files'); }
  foreach ($ids as $id) { if (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)) { throw new \InvalidArgumentException('Invalid asset ID'); } }
  $ids=array_values(array_unique($ids));sort($ids);
  return $this->writes->transaction(function () use ($ids,$restore): int {
   foreach ($ids as $id) {
    $row=$this->writes->lockState($id);
    if ($row===null||($restore?($row['deleted_at']===null):($row['deleted_at']!==null||(bool)$row['published']))) { throw new \InvalidArgumentException('Only private active files can be trashed; only trashed files can be restored'); }
    $this->writes->setDeletedLocked($id,$restore?null:gmdate('Y-m-d H:i:s'));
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
   return $this->writes->transaction(function () use ($ids,$folder,$actor,&$created): int {
    $this->assertFolder($folder);
    foreach ($ids as $id) {
     $row=$this->writes->lockActive($id);
     if ($row===null) { throw new \InvalidArgumentException('Asset not found'); }
     $new=bin2hex(random_bytes(16));$ext=self::TYPES[$row['mime']];
     $suffixes=['.'.$ext];if ($row['width']!==null) { $suffixes[]='-thumb.webp'; }
     foreach ($suffixes as $suffix) {
      $dest=$this->storage->path($new,$suffix);$created[]=$dest;
      $this->storage->copy($this->storage->path($id,$suffix),$dest);
     }
     $name=pathinfo($row['filename'],PATHINFO_FILENAME).'-copy.'.$ext;
     if (strlen($name)>240) { $name='copy-'.$new.'.'.$ext; }
     $this->writes->insert(['id'=>$new,'filename'=>$name,'mime'=>$row['mime'],'size_bytes'=>$row['size_bytes'],'sha256'=>$row['sha256'],'alt_de'=>$row['alt_de'],'alt_en'=>$row['alt_en'],'width'=>$row['width'],'height'=>$row['height'],'published'=>0,'created_at'=>gmdate('Y-m-d H:i:s'),'actor_id'=>$actor,'folder_id'=>$folder,'source_asset_id'=>$id,'root_asset_id'=>$row['root_asset_id']??$id,'transformation'=>json_encode(['operation'=>'copy'],JSON_THROW_ON_ERROR)]);
    }
    return count($ids);
   });
  } catch (\Throwable $e) { foreach ($created as $path) { if (is_file($path)) { unlink($path); } } throw $e; }
 }

 public function versions(string $id,int $page=1): ?array
 {
  $result=$this->versionsService->versions($id,$page);
  if ($result===null) { return null; }
  $result['items']=array_map($this->view(...),$result['items']);
  return $result;
 }
 public function integrity(int $page=1): array
 {
  return $this->integrityService->integrity($page);
 }
 public function file(string $id,bool $public=false,?string $extension=null,bool $thumbnail=false): ?array
 {
  if (!preg_match('/^[a-f0-9]{32}$/D',$id)) { return null; }
  // Binary delivery does not need labels, transformation JSON or presentation metadata.
  $row=$this->reads->binaryMetadata($id,$public);
  if ($row===null) { return null; }
  $ext=self::TYPES[$row['mime']]??null;
  if ($ext===null||($extension!==null&&$extension!==$ext)||($thumbnail&&$row['width']===null)) { return null; }
  $path=$this->storage->path($id,$thumbnail?'-thumb.webp':'.'.$ext);
  return $this->storage->readable($path)?['path'=>$path,'etag'=>$row['sha256'],'mime'=>$thumbnail?'image/webp':$row['mime'],'filename'=>$id.'.'.($thumbnail?'webp':$ext)]:null;
 }
}
