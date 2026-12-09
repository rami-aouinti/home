<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Offline, operator-directed recovery. Never removes objects or grants clearance. */
final readonly class VaultControlledRecovery {
 public function __construct(#[Autowire(service:'doctrine.dbal.default_connection')] private Connection $source,#[Autowire(service:'doctrine.dbal.vault_connection')] private Connection $target,private VaultStorage $storage,private VaultFilePolicy $policy){}
 private function guard():void {
  if(PHP_SAPI!=='cli'||getenv('WORKSPACE_VAULT_OFFLINE_RECOVERY')!=='1'||getenv('WORKSPACE_VAULT_ENABLED')==='1')throw new \RuntimeException('Offline recovery disabled');
  if($this->target->fetchOne('SELECT DATABASE()')!=='workspace_vault'||$this->source->fetchOne('SELECT DATABASE()')!=='portfolio')throw new \RuntimeException('Unexpected schema');
  foreach(['workspace_vault_quota','workspace_vault_object','workspace_vault_attachment','workspace_vault_selection','workspace_vault_selection_event','workspace_vault_scan_event'] as $table)
   if($this->source->fetchOne('SELECT 1 FROM '.$table.' LIMIT 1')!==false)throw new \RuntimeException('Legacy ledger is not empty');
 }
 public function recover(int $owner,string $document,string $id,bool $apply=false):array {
  $this->guard();
  if($owner<1||!preg_match('/^[a-f0-9]{32}$/D',$document)||!preg_match('/^[a-f0-9]{32}$/D',$id))throw new \InvalidArgumentException('Invalid identity');
  if($this->source->fetchOne('SELECT document_id FROM workspace_vault_document_pin WHERE owner_id=? AND document_id=?',[$owner,$document])===false)throw new \RuntimeException('Missing source pin');
  if((int)$this->target->fetchOne("SELECT GET_LOCK('portfolio_vault_scan',0)")!==1)throw new \RuntimeException('Vault worker busy');
  try{
   return $this->target->transactional(function()use($owner,$document,$id,$apply):array{
    $r=$this->target->fetchAssociative("SELECT size_bytes,key_version,mime FROM vault_object WHERE owner_id=? AND document_id=? AND id=? AND state='pending' AND scan_state='quarantined' AND created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR) FOR UPDATE",[$owner,$document,$id]);
    if($r===false)throw new \RuntimeException('No eligible pending object');
    $bytes=$this->storage->readForRecovery($owner,$id,(int)$r['key_version']);$meta=$this->policy->inspect($bytes);unset($bytes);
    if($meta['size']!==(int)$r['size_bytes']||$meta['mime']!==$r['mime'])throw new \RuntimeException('Object metadata mismatch');
    if($apply&&$this->target->executeStatement("UPDATE vault_object SET state='committed' WHERE owner_id=? AND document_id=? AND id=? AND state='pending' AND scan_state='quarantined'",[$owner,$document,$id])!==1)throw new \RuntimeException('Recovery conflict');
    return ['verified'=>true,'committed'=>$apply,'quarantined'=>true,'quotaChanged'=>false];
   });
  }finally{$this->target->fetchOne("SELECT RELEASE_LOCK('portfolio_vault_scan')");}
 }
 public function reconcileQuota(int $owner,bool $apply=false):array {
  $this->guard();if($owner<1)throw new \InvalidArgumentException('Invalid owner');
  return $this->target->transactional(function()use($owner,$apply):array{
   $q=$this->target->fetchAssociative('SELECT reserved_bytes,reserved_objects FROM vault_quota WHERE owner_id=? FOR UPDATE',[$owner]);
   if($q===false)throw new \RuntimeException('Quota ledger absent');
   $actual=$this->target->fetchAssociative('SELECT COUNT(*) AS n,COALESCE(SUM(size_bytes),0) AS bytes FROM vault_object WHERE owner_id=?',[$owner]);
   $n=(int)$actual['n'];$bytes=(int)$actual['bytes'];
   // Never reduce reservations automatically; missing objects need separate investigation.
   if($n<(int)$q['reserved_objects']||$bytes<(int)$q['reserved_bytes']||$n>VaultQuota::MAX_OBJECTS||$bytes>VaultQuota::MAX_BYTES)throw new \RuntimeException('Manual quota review required');
   $changed=$n!==(int)$q['reserved_objects']||$bytes!==(int)$q['reserved_bytes'];
   if($apply&&$changed)$this->target->update('vault_quota',['reserved_objects'=>$n,'reserved_bytes'=>$bytes],['owner_id'=>$owner]);
   return ['objects'=>$n,'bytes'=>$bytes,'mismatch'=>$changed,'changesApplied'=>$apply&&$changed];
  });
 }
}
