<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
final readonly class DocumentVersions {
 public function __construct(private Connection $db){}
 /** Caller holds the record lock or has just inserted the record in its transaction. */
 public function snapshot(int $owner,string $id,?int $restoredFrom=null):void{
  if(!$this->db->isTransactionActive())throw new \LogicException('Snapshot requires transaction');
  $n=$this->db->executeStatement('INSERT INTO workspace_document_version (owner_id,document_id,version,title,category,status,tags,expires_on,reminder_days,restored_from,created_at) SELECT owner_id,id,revision,title,category,status,tags,expires_on,reminder_days,?,updated_at FROM workspace_document_record WHERE owner_id=? AND id=?',[$restoredFrom,$owner,$id]);
  if($n!==1)throw new \RuntimeException('Document snapshot failed');
 }
 public function list(int $owner,string $id,int $page):?array{
  $rev=$this->db->fetchOne('SELECT revision FROM workspace_document_record WHERE owner_id=? AND id=?',[$owner,$id]);if($rev===false)return null;
  return ['activeVersion'=>(int)$rev,'items'=>$this->db->fetchAllAssociative('SELECT version,title,category,status,tags,expires_on,reminder_days,restored_from,created_at FROM workspace_document_version WHERE owner_id=? AND document_id=? ORDER BY version DESC LIMIT 30 OFFSET '.(($page-1)*30),[$owner,$id]),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_document_version WHERE owner_id=? AND document_id=?',[$owner,$id]),'page'=>$page,'pageSize'=>30];
 }
 public function restore(int $owner,string $id,int $version,int $revision):?array{
  if($version<1||$revision<1)throw new \InvalidArgumentException('Invalid version');
  return $this->db->transactional(function()use($owner,$id,$version,$revision):?array{
   $current=$this->db->fetchAssociative('SELECT id,revision FROM workspace_document_record WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$id]);
   if($current===false||(int)$current['revision']!==$revision)return null;
   $old=$this->db->fetchAssociative('SELECT title,category,status,tags,expires_on,reminder_days FROM workspace_document_version WHERE owner_id=? AND document_id=? AND version=?',[$owner,$id,$version]);
   if($old===false)throw new \InvalidArgumentException('Version not found');
   if($version!==$revision){
    $this->db->update('workspace_document_record',$old+['revision'=>$revision+1,'updated_at'=>gmdate('Y-m-d H:i:s')],['owner_id'=>$owner,'id'=>$id,'revision'=>$revision]);
    $this->snapshot($owner,$id,$version);
   }
   return $this->db->fetchAssociative('SELECT id,title,category,status,revision,updated_at,tags,expires_on,reminder_days FROM workspace_document_record WHERE owner_id=? AND id=?',[$owner,$id])?:null;
  });
 }
}
