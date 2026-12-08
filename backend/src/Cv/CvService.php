<?php
declare(strict_types=1);
namespace App\Cv;
use App\Profile\ProfileReader;
use App\Career\CareerStore;
use App\Technology\TechnologyStore;
use App\Media\MediaLibrary;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
final readonly class CvService
{
 public function __construct(private Connection $db,private ProfileReader $profiles,private CareerStore $career,private TechnologyStore $technology,private MediaLibrary $media,private CvRenderer $renderer,#[Autowire('%kernel.project_dir%/var/cv')] private string $root) {}
 public function generate(string $locale,string $template,int $actor): array
 {
  [$data,$portrait]=$this->source($locale,$template);
  $pdf=$this->renderer->render($data,$locale,$template,$portrait);
  if (!str_starts_with($pdf,'%PDF-')||strlen($pdf)>10*1024*1024) { throw new \RuntimeException('Invalid generated PDF'); }
  $id=bin2hex(random_bytes(16)); $path=$this->root.'/'.$id.'.pdf';
  if (!is_dir($this->root)&&!mkdir($this->root,0700,true)&&!is_dir($this->root)) { throw new \RuntimeException('CV storage unavailable'); }
  if (file_put_contents($path,$pdf,LOCK_EX)!==strlen($pdf)) { @unlink($path); throw new \RuntimeException('CV write failed'); }
  chmod($path,0600);
  try { $this->db->insert('portfolio_cv',['id'=>$id,'locale'=>$locale,'template'=>$template,'size_bytes'=>strlen($pdf),'sha256'=>hash('sha256',$pdf),'source_hash'=>$this->fingerprint($data,$portrait),'created_at'=>gmdate('Y-m-d H:i:s'),'actor_id'=>$actor]); }
  catch (\Throwable $e) { unlink($path); throw $e; }
  return $this->find($id)??throw new \RuntimeException('CV metadata unavailable');
 }
 private function source(string $locale,string $template): array
 {
  $data=$this->db->transactional(function () use ($locale): array {
   $p=$this->profiles->find($locale); $c=$this->career->read($locale); $t=$this->technology->read($locale);
   if ($p===null||$c===null||$t===null) { throw new \RuntimeException('Published content unavailable'); }
   return ['profile'=>$p,'career'=>$c['career'],'technology'=>$t['technology']];
  });
  $portrait=null;
  if ($template==='premium'&&preg_match('~^/api/v1/media/([a-f0-9]{32})\.(jpg|png|webp)$~D',$data['profile']['portraitUrl'],$m)) {
   $file=$this->media->file($m[1],true,$m[2],true);
   if ($file!==null&&filesize($file['path'])<=1024*1024) {
    $img=@imagecreatefromwebp($file['path']);
    if ($img!==false) { ob_start(); imagepng($img); $bytes=ob_get_clean(); imagedestroy($img); if (is_string($bytes)) { $portrait='data:image/png;base64,'.base64_encode($bytes); } }
   }
  }
  return [$data,$portrait];
 }
 private function fingerprint(array $data,?string $portrait): string
 {
  return hash('sha256',json_encode([$data,$portrait],JSON_THROW_ON_ERROR));
 }
 public function workspace(): array
 {
  $current=[];
  foreach (['de','en'] as $locale) {
   foreach (['premium','ats'] as $template) {
    [$data,$portrait]=$this->source($locale,$template);
    $current[$locale][$template]=$this->fingerprint($data,$portrait);
   }
  }
  $items=$this->history();
  foreach ($items as &$item) {
   $item['stale']=!hash_equals($current[$item['locale']][$item['template']],$item['sourceHash']);
   $item['fileAvailable']=$this->path($item['id'])!==null;
  }
  unset($item);
  $publications=[];
  foreach ($current as $locale=>$templates) {
   foreach ($templates as $template=>$hash) {
    $id=$this->publicId($locale,$template);
    $item=$id===null?null:$this->find($id);
    $publications[]=['locale'=>$locale,'template'=>$template,'id'=>$id,'stale'=>$item===null?null:!hash_equals($hash,$item['sourceHash']),'fileAvailable'=>$id!==null&&$this->path($id)!==null];
   }
  }
  return ['items'=>$items,'publications'=>$publications];
 }
 public function find(string $id): ?array
 {
  $row=$this->db->fetchAssociative('SELECT c.*, EXISTS(SELECT 1 FROM portfolio_cv_publication p WHERE p.cv_id=c.id) AS published FROM portfolio_cv c WHERE c.id=?',[$id]); return $row===false?null:$this->view($row);
 }
 private function view(array $row): array
 {
  return ['id'=>$row['id'],'locale'=>$row['locale'],'template'=>$row['template'],'sizeBytes'=>(int)$row['size_bytes'],'sha256'=>$row['sha256'],'sourceHash'=>$row['source_hash'],'createdAt'=>$row['created_at'],'published'=>(bool)$row['published']];
 }
 public function history(): array
 {
  return array_map($this->view(...),$this->db->fetchAllAssociative('SELECT c.*, EXISTS(SELECT 1 FROM portfolio_cv_publication p WHERE p.cv_id=c.id) AS published FROM portfolio_cv c ORDER BY created_at DESC,id DESC LIMIT 50'));
 }
 public function publish(string $id): bool
 {
  $item=$this->find($id);
  if ($item===null||$this->path($id)===null) { return false; }
  $this->db->executeStatement('INSERT INTO portfolio_cv_publication (locale,template,cv_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE cv_id=?',[$item['locale'],$item['template'],$id,$id]); return true;
 }
 public function unpublish(string $locale,string $template): void { $this->db->delete('portfolio_cv_publication',['locale'=>$locale,'template'=>$template]); }
 public function publicId(string $locale,string $template): ?string
 {
  $id=$this->db->fetchOne('SELECT cv_id FROM portfolio_cv_publication WHERE locale=? AND template=?',[$locale,$template]); return $id===false?null:(string)$id;
 }
 public function path(string $id): ?string
 {
  if (!preg_match('/^[a-f0-9]{32}$/D',$id)) { return null; }
  $path=$this->root.'/'.$id.'.pdf'; return is_file($path)?$path:null;
 }
}
