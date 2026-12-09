<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Staging repository only. No live HTTP or legacy pipeline routing. */
final readonly class IsolatedVaultRepository {
 public function __construct(#[Autowire(service:'doctrine.dbal.vault_connection')] private Connection $db){}
 private function identity(int $owner,string ...$ids):void {
  if($owner<1)throw new \InvalidArgumentException('Invalid owner');
  foreach($ids as $id)if(!preg_match('/^[a-f0-9]{32}$/D',$id))throw new \InvalidArgumentException('Invalid identity');
 }
 /** Registry entries must be provisioned by a future lifecycle coordinator, never by client input. */
 public function reserve(int $owner,string $document,string $id,int $bytes,int $keyVersion,string $mime):int {
  $this->identity($owner,$document,$id);
  if($bytes<1||$bytes>VaultCrypto::MAX_BYTES||$keyVersion<1||$keyVersion>9999||!in_array($mime,['application/pdf','image/png','image/jpeg'],true))throw new \InvalidArgumentException('Invalid object metadata');
  return $this->db->transactional(function()use($owner,$document,$id,$bytes,$keyVersion,$mime):int{
   $version=$this->db->fetchOne('SELECT next_version FROM vault_document WHERE owner_id=? AND document_id=? FOR UPDATE',[$owner,$document]);
   if($version===false)throw new \InvalidArgumentException('Document not registered');
   $this->db->executeStatement('INSERT INTO vault_quota (owner_id) VALUES (?) ON DUPLICATE KEY UPDATE owner_id=owner_id',[$owner]);
   if($this->db->executeStatement('UPDATE vault_quota SET reserved_bytes=reserved_bytes+?,reserved_objects=reserved_objects+1 WHERE owner_id=? AND reserved_bytes<=? AND reserved_objects<?',[$bytes,$owner,VaultQuota::MAX_BYTES-$bytes,VaultQuota::MAX_OBJECTS])!==1)throw new \InvalidArgumentException('Vault quota exceeded');
   $this->db->insert('vault_object',['id'=>$id,'owner_id'=>$owner,'document_id'=>$document,'version_no'=>(int)$version,'size_bytes'=>$bytes,'key_version'=>$keyVersion,'state'=>'pending','mime'=>$mime,'scan_state'=>'quarantined','created_at'=>gmdate('Y-m-d H:i:s')]);
   $this->db->executeStatement('UPDATE vault_document SET next_version=next_version+1 WHERE owner_id=? AND document_id=?',[$owner,$document]);
   return (int)$version;
  });
 }
 /** Caller must have verified the published encrypted object. */
 public function commit(int $owner,string $document,string $id):bool {
  $this->identity($owner,$document,$id);
  return $this->db->update('vault_object',['state'=>'committed'],['owner_id'=>$owner,'document_id'=>$document,'id'=>$id,'state'=>'pending'])===1;
 }
 public function usage(int $owner):array {
  $this->identity($owner);
  $r=$this->db->fetchAssociative('SELECT reserved_bytes,reserved_objects FROM vault_quota WHERE owner_id=?',[$owner]);
  return ['bytes'=>(int)($r['reserved_bytes']??0),'objects'=>(int)($r['reserved_objects']??0),'maxBytes'=>VaultQuota::MAX_BYTES,'maxObjects'=>VaultQuota::MAX_OBJECTS];
 }
 public function objects(int $owner,string $document):array {
  $this->identity($owner,$document);
  return $this->db->fetchAllAssociative('SELECT id,version_no,size_bytes,key_version,state,mime,scan_state,scanned_at,scan_attempts,created_at FROM vault_object WHERE owner_id=? AND document_id=? ORDER BY version_no DESC LIMIT 200',[$owner,$document]);
 }
 public function object(int $owner,string $document,string $id):?array {
  $this->identity($owner,$document,$id);
  return $this->db->fetchAssociative('SELECT id,version_no,size_bytes,key_version,state,mime,scan_state,scanned_at FROM vault_object WHERE owner_id=? AND document_id=? AND id=?',[$owner,$document,$id])?:null;
 }
 public function selection(int $owner,string $document):array {
  $this->identity($owner,$document);
  $row=$this->db->fetchAssociative("SELECT s.revision,CASE WHEN o.state='committed' AND o.scan_state='cleared' AND o.scanned_at BETWEEN DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 DAY) AND UTC_TIMESTAMP() THEN s.object_id ELSE NULL END AS active_id FROM vault_selection s LEFT JOIN vault_object o ON o.owner_id=s.owner_id AND o.document_id=s.document_id AND o.id=s.object_id WHERE s.owner_id=? AND s.document_id=?",[$owner,$document]);
  return ['revision'=>(int)($row['revision']??0),'activeId'=>$row['active_id']??null];
 }
 public function history(int $owner,string $document,int $page):array {
  $this->identity($owner,$document);$page=max(1,min(1000,$page));
  return ['items'=>$this->db->fetchAllAssociative('SELECT e.revision,e.object_id,o.version_no,e.created_at FROM vault_selection_event e JOIN vault_object o ON o.owner_id=e.owner_id AND o.document_id=e.document_id AND o.id=e.object_id WHERE e.owner_id=? AND e.document_id=? ORDER BY e.revision DESC LIMIT 30 OFFSET '.(($page-1)*30),[$owner,$document]),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM vault_selection_event WHERE owner_id=? AND document_id=?',[$owner,$document]),'page'=>$page];
 }
 /** Only for a trusted scanner worker after content authentication. */
 public function recordVerdict(int $owner,string $document,string $id,string $verdict):bool {
  $this->identity($owner,$document,$id);
  if(!in_array($verdict,['cleared','infected','error'],true))throw new \InvalidArgumentException('Invalid verdict');
  return $this->db->transactional(function()use($owner,$document,$id,$verdict):bool{
   $now=gmdate('Y-m-d H:i:s');
   $n=$this->db->executeStatement("UPDATE vault_object SET scan_state=?,scanned_at=?,scan_attempts=scan_attempts+1 WHERE owner_id=? AND document_id=? AND id=? AND state='committed' AND (scan_state IN ('quarantined','error') OR (scan_state='cleared' AND (scanned_at IS NULL OR scanned_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 DAY))))",[$verdict,$now,$owner,$document,$id]);
   if($n!==1)return false;
   $this->db->insert('vault_scan_event',['owner_id'=>$owner,'document_id'=>$document,'object_id'=>$id,'verdict'=>$verdict,'created_at'=>$now]);return true;
  });
 }
 public function select(int $owner,string $document,string $id,int $revision):?array {
  $this->identity($owner,$document,$id);
  if($revision<0)throw new \InvalidArgumentException('Invalid revision');
  return $this->db->transactional(function()use($owner,$document,$id,$revision):?array{
   if($this->db->fetchOne('SELECT document_id FROM vault_document WHERE owner_id=? AND document_id=? FOR UPDATE',[$owner,$document])===false)return null;
   $current=$this->db->fetchAssociative('SELECT revision,object_id FROM vault_selection WHERE owner_id=? AND document_id=?',[$owner,$document]);
   if((int)($current['revision']??0)!==$revision)return null;
   if($this->db->fetchOne("SELECT id FROM vault_object WHERE owner_id=? AND document_id=? AND id=? AND state='committed' AND scan_state='cleared' AND scanned_at BETWEEN DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 DAY) AND UTC_TIMESTAMP() FOR UPDATE",[$owner,$document,$id])===false)throw new \InvalidArgumentException('Object not eligible');
   if(($current['object_id']??null)===$id)return ['revision'=>$revision,'activeId'=>$id];
   $key=['owner_id'=>$owner,'document_id'=>$document];$next=$revision+1;
   if($current===false)$this->db->insert('vault_selection',$key+['object_id'=>$id,'revision'=>$next]);
   else $this->db->update('vault_selection',['object_id'=>$id,'revision'=>$next],$key+['revision'=>$revision]);
   $this->db->insert('vault_selection_event',$key+['object_id'=>$id,'revision'=>$next,'created_at'=>gmdate('Y-m-d H:i:s')]);
   return ['revision'=>$next,'activeId'=>$id];
  });
 }
}
