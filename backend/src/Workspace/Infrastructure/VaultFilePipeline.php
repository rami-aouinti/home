<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
/** Internal quarantine pipeline. No public controller; no automatic clearance. */
final readonly class VaultFilePipeline {
 public function __construct(private Connection $db,private VaultStorage $storage,private VaultQuota $quota,private VaultFilePolicy $policy,private VaultBinaryVersions $versions){}
 public function ingest(int $owner,string $documentId,string $bytes):string {
  if((getenv('WORKSPACE_VAULT_REPOSITORY')?:'legacy')!=='legacy'||getenv('WORKSPACE_VAULT_ENABLED')!=='1')throw new \RuntimeException('Vault disabled');
  if($this->db->isTransactionActive())throw new \LogicException('Vault ingest requires independent transactions');
  $meta=$this->policy->inspect($bytes);$version=$this->storage->activeVersion();$id=bin2hex(random_bytes(16));
  $this->db->transactional(function()use($owner,$documentId,$id,$meta,$version):void{
   if($this->db->fetchOne('SELECT id FROM workspace_document_record WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$documentId])===false)throw new \InvalidArgumentException('Document not found');
   $this->quota->reserve($owner,$id,$meta['size'],$version);
   $this->db->insert('workspace_vault_attachment',['object_id'=>$id,'owner_id'=>$owner,'document_id'=>$documentId,'mime'=>$meta['mime'],'version_no'=>$this->versions->nextNumber($owner,$documentId),'scan_state'=>'quarantined','created_at'=>gmdate('Y-m-d H:i:s')]);
  });
  // Failure leaves a quota-counted pending reservation; reconcile offline, never blindly release.
  $this->storage->putReserved($owner,$id,$bytes,$version);
  if(!$this->quota->commit($owner,$id))throw new \RuntimeException('Vault reservation commit failed');
  return $id;
 }
 public function readCleared(int $owner,string $documentId,string $id):array {
  if((getenv('WORKSPACE_VAULT_REPOSITORY')?:'legacy')!=='legacy'||getenv('WORKSPACE_VAULT_ENABLED')!=='1')throw new \RuntimeException('Vault disabled');
  $row=$this->db->fetchAssociative("SELECT o.size_bytes,o.key_version,a.mime FROM workspace_vault_attachment a JOIN workspace_vault_object o ON o.id=a.object_id AND o.owner_id=a.owner_id JOIN workspace_document_record d ON d.id=a.document_id AND d.owner_id=a.owner_id WHERE a.owner_id=? AND a.document_id=? AND a.object_id=? AND a.scan_state='cleared' AND o.state='committed'",[$owner,$documentId,$id]);
  if($row===false)throw new \InvalidArgumentException('File unavailable');
  $bytes=$this->storage->read($owner,$id,(int)$row['key_version']);
  if(strlen($bytes)!==(int)$row['size_bytes'])throw new \RuntimeException('Vault size mismatch');
  $meta=$this->policy->inspect($bytes);
  if($meta['mime']!==$row['mime'])throw new \RuntimeException('Vault MIME mismatch');
  return ['bytes'=>$bytes,'mime'=>$meta['mime'],'extension'=>$meta['extension']];
 }
}
