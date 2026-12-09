<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
final readonly class VaultBinaryVersions {
 public function __construct(private Connection $db){}
 /** Called only while the owner-scoped document row is locked. */
 public function nextNumber(int $owner,string $document):int {
  if(!$this->db->isTransactionActive())throw new \LogicException('Version allocation requires transaction');
  return 1+(int)$this->db->fetchOne('SELECT COALESCE(MAX(version_no),0) FROM workspace_vault_attachment WHERE owner_id=? AND document_id=?',[$owner,$document]);
 }
 public function state(int $owner,string $document):array {
  $row=$this->db->fetchAssociative('SELECT s.revision,CASE WHEN a.scan_state=\'cleared\' AND o.state=\'committed\' THEN s.object_id ELSE NULL END AS active_id FROM workspace_vault_selection s LEFT JOIN workspace_vault_attachment a ON a.owner_id=s.owner_id AND a.document_id=s.document_id AND a.object_id=s.object_id LEFT JOIN workspace_vault_object o ON o.owner_id=a.owner_id AND o.id=a.object_id WHERE s.owner_id=? AND s.document_id=?',[$owner,$document]);
  return ['revision'=>(int)($row['revision']??0),'activeId'=>$row['active_id']??null];
 }
 public function history(int $owner,string $document,int $page):?array {
  if($this->db->fetchOne('SELECT id FROM workspace_document_record WHERE owner_id=? AND id=?',[$owner,$document])===false)return null;
  return ['items'=>$this->db->fetchAllAssociative('SELECT e.revision,e.object_id,a.version_no,e.created_at FROM workspace_vault_selection_event e LEFT JOIN workspace_vault_attachment a ON a.owner_id=e.owner_id AND a.document_id=e.document_id AND a.object_id=e.object_id WHERE e.owner_id=? AND e.document_id=? ORDER BY e.revision DESC LIMIT 30 OFFSET '.(($page-1)*30),[$owner,$document]),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_vault_selection_event WHERE owner_id=? AND document_id=?',[$owner,$document]),'page'=>$page];
 }
 public function select(int $owner,string $document,string $object,int $revision):?array {
  if($revision<0)throw new \InvalidArgumentException('Invalid selection revision');
  return $this->db->transactional(function()use($owner,$document,$object,$revision):?array{
   if($this->db->fetchOne('SELECT id FROM workspace_document_record WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$document])===false)return null;
   $current=$this->state($owner,$document);
   if($current['revision']!==$revision)return null;
   $eligible=$this->db->fetchOne("SELECT a.object_id FROM workspace_vault_attachment a JOIN workspace_vault_object o ON o.owner_id=a.owner_id AND o.id=a.object_id WHERE a.owner_id=? AND a.document_id=? AND a.object_id=? AND a.scan_state='cleared' AND o.state='committed' FOR UPDATE",[$owner,$document,$object]);
   if($eligible===false)throw new \InvalidArgumentException('Only committed and cleared files may be selected');
   if($current['activeId']===$object)return $current;
   $next=$revision+1;
   if($revision===0)$this->db->insert('workspace_vault_selection',['owner_id'=>$owner,'document_id'=>$document,'object_id'=>$object,'revision'=>$next]);
   else $this->db->update('workspace_vault_selection',['object_id'=>$object,'revision'=>$next],['owner_id'=>$owner,'document_id'=>$document,'revision'=>$revision]);
   $this->db->insert('workspace_vault_selection_event',['owner_id'=>$owner,'document_id'=>$document,'object_id'=>$object,'revision'=>$next,'created_at'=>gmdate('Y-m-d H:i:s')]);
   return ['revision'=>$next,'activeId'=>$object];
  });
 }
}
