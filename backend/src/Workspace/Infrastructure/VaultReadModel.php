<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
/** Metadata only. File transfers are deliberately not exposed. */
final readonly class VaultReadModel {
 public function __construct(private Connection $db,private VaultQuota $quota,private VaultBinaryVersions $versions){}
 public function summary(int $owner,string $today):array {
  $counts=$this->db->fetchAllAssociative('SELECT category,COUNT(*) AS total FROM workspace_document_record WHERE owner_id=? GROUP BY category',[$owner]);
  $countsByStatus=$this->db->fetchAssociative("SELECT COALESCE(SUM(status='needed'),0) AS needed,COALESCE(SUM(status<>'archived' AND expires_on<?),0) AS expired,COALESCE(SUM(status<>'archived' AND expires_on BETWEEN ? AND DATE_ADD(?,INTERVAL 30 DAY)),0) AS expiring,COALESCE(SUM(status='archived'),0) AS archived FROM workspace_document_record WHERE owner_id=?",[$today,$today,$today,$owner]);
  return ['today'=>$today,'attention'=>array_map('intval',$countsByStatus?:[]),'usage'=>$this->quota->usage($owner),'categories'=>array_map(static fn(array $r):array=>['category'=>$r['category'],'total'=>(int)$r['total']],$counts),'transfersEnabled'=>false,'maxFileBytes'=>VaultCrypto::MAX_BYTES];
 }
 public function attachments(int $owner,string $document):?array {
  if($this->db->fetchOne('SELECT id FROM workspace_document_record WHERE owner_id=? AND id=?',[$owner,$document])===false)return null;
  $rows=$this->db->fetchAllAssociative("SELECT a.object_id AS id,a.version_no,a.mime,a.scan_state,a.scanned_at,a.scan_attempts,o.state,o.size_bytes,a.created_at FROM workspace_vault_attachment a JOIN workspace_vault_object o ON o.owner_id=a.owner_id AND o.id=a.object_id WHERE a.owner_id=? AND a.document_id=? ORDER BY a.version_no DESC LIMIT 200",[$owner,$document]);
  return ['items'=>array_map(static fn(array $r):array=>['id'=>$r['id'],'version'=>(int)$r['version_no'],'mime'=>$r['mime'],'scanState'=>$r['scan_state'],'scannedAt'=>$r['scanned_at'],'scanAttempts'=>(int)$r['scan_attempts'],'storageState'=>$r['state'],'bytes'=>(int)$r['size_bytes'],'createdAt'=>$r['created_at'],'downloadEnabled'=>false],$rows),'selection'=>$this->versions->state($owner,$document),'transfersEnabled'=>false];
 }
}
