<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
/** Offline, single-object worker. Quarantine errors retry after one hour. */
final readonly class VaultScanRunner {
 public function __construct(private Connection $db,private VaultStorage $storage,private VaultFilePolicy $policy,private VaultMalwareScanner $scanner){}
 public function run():array {
  if(getenv('WORKSPACE_VAULT_ENABLED')!=='1'||getenv('WORKSPACE_VAULT_SCAN_ENABLED')!=='1')return ['status'=>'disabled'];
  $lock=$this->db->fetchOne("SELECT GET_LOCK('portfolio_vault_scan',0)");
  if((int)$lock!==1)return ['status'=>'busy'];
  try{
   $r=$this->db->fetchAssociative("SELECT a.object_id,a.owner_id,a.mime,o.key_version,o.size_bytes FROM workspace_vault_attachment a JOIN workspace_vault_object o ON o.owner_id=a.owner_id AND o.id=a.object_id WHERE o.state='committed' AND (a.scan_state='quarantined' OR (a.scan_state='error' AND a.scanned_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR))) ORDER BY a.created_at,a.object_id LIMIT 1");
   if($r===false)return ['status'=>'empty'];
   $owner=(int)$r['owner_id'];$id=$r['object_id'];$verdict='error';
   try{$bytes=$this->storage->read($owner,$id,(int)$r['key_version']);$meta=$this->policy->inspect($bytes);if($meta['size']===(int)$r['size_bytes']&&$meta['mime']===$r['mime'])$verdict=$this->scanner->scan($bytes);unset($bytes);}catch(\Throwable){$verdict='error';}
   return $this->db->transactional(function()use($owner,$id,$verdict):array{
    $n=$this->db->executeStatement("UPDATE workspace_vault_attachment SET scan_state=?,scanned_at=?,scan_attempts=scan_attempts+1 WHERE owner_id=? AND object_id=? AND scan_state IN ('quarantined','error') AND EXISTS(SELECT 1 FROM workspace_vault_object o WHERE o.owner_id=? AND o.id=? AND o.state='committed')",[$verdict,gmdate('Y-m-d H:i:s'),$owner,$id,$owner,$id]);
    if($n!==1)return ['status'=>'skipped'];
    $this->db->insert('workspace_vault_scan_event',['owner_id'=>$owner,'object_id'=>$id,'verdict'=>$verdict,'created_at'=>gmdate('Y-m-d H:i:s')]);return ['status'=>$verdict];
   });
  }finally{$this->db->fetchOne("SELECT RELEASE_LOCK('portfolio_vault_scan')");}
 }
}
