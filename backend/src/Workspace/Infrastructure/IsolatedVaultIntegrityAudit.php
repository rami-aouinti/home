<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
/** Read-only offline audit. Never clears quarantine, releases quota or deletes files. */
final readonly class IsolatedVaultIntegrityAudit {
 private const ROOT='/app/var/private-vault';
 public function __construct(#[\Symfony\Component\DependencyInjection\Attribute\Autowire(service:'doctrine.dbal.vault_connection')] private Connection $db,private VaultStorage $storage,private VaultFilePolicy $policy){}
 public function run(bool $verifyContent=false):array{
  $report=['quotaMismatches'=>0,'pending'=>0,'recoverablePending'=>0,'missing'=>0,'invalid'=>0,'orphanObjects'=>0,'temporaryFiles'=>0,'checked'=>0,'contentChecked'=>0,'contentVerification'=>$verifyContent,'storageUnavailable'=>false];
  $report['quotaMismatches']=(int)$this->db->fetchOne('SELECT COUNT(*) FROM vault_quota q LEFT JOIN (SELECT owner_id,COUNT(*) AS n,SUM(size_bytes) AS bytes FROM vault_object GROUP BY owner_id) o ON o.owner_id=q.owner_id WHERE q.reserved_objects<>COALESCE(o.n,0) OR q.reserved_bytes<>COALESCE(o.bytes,0)');
  if(realpath(self::ROOT)!==self::ROOT||!is_readable(self::ROOT)||!is_dir(self::ROOT)||(fileperms(self::ROOT)&0077)!==0){$report['storageUnavailable']=true;return $report;}
  $cursor='';
  do{
   $rows=$this->db->fetchAllAssociative('SELECT o.id,o.owner_id,o.size_bytes,o.key_version,o.state,o.mime FROM vault_object o WHERE o.id>? ORDER BY o.id LIMIT 100',[$cursor]);
   foreach($rows as $row){
    $cursor=$row['id'];$report['checked']++;$pending=$row['state']==='pending';if($pending)$report['pending']++;
    if(!preg_match('/^[a-f0-9]{32}$/D',$cursor)||$row['mime']===null){$report['invalid']++;continue;}
    $path=self::ROOT.'/'.$cursor.'.enc';clearstatcache(true,$path);
    if(is_link($path)){$report['invalid']++;continue;}
    if(!is_file($path)){$report['missing']++;continue;}
    if(filesize($path)!==(int)$row['size_bytes']+VaultCrypto::HEADER_BYTES||(fileperms($path)&0077)!==0){$report['invalid']++;continue;}
    if($verifyContent){
     try{$bytes=$this->storage->read((int)$row['owner_id'],$cursor,(int)$row['key_version']);$meta=$this->policy->inspect($bytes);if($meta['size']!==(int)$row['size_bytes']||$meta['mime']!==$row['mime'])throw new \RuntimeException('Mismatch');$report['contentChecked']++;if($pending)$report['recoverablePending']++;unset($bytes);}
     catch(\Throwable){$report['invalid']++;}
    }
   }
  }while(count($rows)===100);
  foreach(new \FilesystemIterator(self::ROOT,\FilesystemIterator::SKIP_DOTS) as $entry){
   $name=$entry->getFilename();
   if(str_starts_with($name,'.pending-')){$report['temporaryFiles']++;continue;}
   if(!preg_match('/^([a-f0-9]{32})\.enc$/D',$name,$m)||$entry->isLink()||!$entry->isFile()){$report['invalid']++;continue;}
   if($this->db->fetchOne('SELECT 1 FROM vault_object WHERE id=?',[$m[1]])===false)$report['orphanObjects']++;
  }
  return $report;
 }
}
