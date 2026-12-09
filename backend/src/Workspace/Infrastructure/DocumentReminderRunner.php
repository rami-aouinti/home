<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
final readonly class DocumentReminderRunner {
 public function __construct(private Connection $db,private WorkspaceStore $workspace){}
 public function run():int{
  $sent=0;
  $owners=$this->db->fetchFirstColumn('SELECT id FROM portfolio_admin WHERE enabled=1 AND workspace_enabled=1 ORDER BY id');
  foreach($owners as $raw){$owner=(int)$raw;$today=(new \DateTimeImmutable('today',new \DateTimeZone($this->workspace->preferences($owner)['preferences']['timezone'])))->format('Y-m-d');
   $ids=$this->db->fetchFirstColumn("SELECT d.id FROM workspace_document_record d WHERE d.owner_id=? AND d.status<>'archived' AND d.expires_on IS NOT NULL AND d.reminder_days IS NOT NULL AND DATE_SUB(d.expires_on,INTERVAL d.reminder_days DAY)<=? AND NOT EXISTS(SELECT 1 FROM workspace_document_reminder r WHERE r.owner_id=d.owner_id AND r.document_id=d.id AND r.expires_on=d.expires_on AND r.reminder_days=d.reminder_days) ORDER BY d.expires_on,d.id LIMIT 30",[$owner,$today]);
   foreach($ids as $id){$sent+=$this->db->transactional(function()use($owner,$today,$id):int{
    if($this->db->fetchOne('SELECT id FROM portfolio_admin WHERE id=? AND enabled=1 AND workspace_enabled=1 FOR SHARE',[$owner])===false)return 0;
    $d=$this->db->fetchAssociative("SELECT expires_on,reminder_days FROM workspace_document_record WHERE owner_id=? AND id=? AND status<>'archived' AND reminder_days IS NOT NULL AND DATE_SUB(expires_on,INTERVAL reminder_days DAY)<=? FOR UPDATE",[$owner,$id,$today]);if($d===false)return 0;
    $key=['owner_id'=>$owner,'document_id'=>$id,'expires_on'=>$d['expires_on'],'reminder_days'=>$d['reminder_days']];
    if($this->db->fetchOne('SELECT 1 FROM workspace_document_reminder WHERE owner_id=? AND document_id=? AND expires_on=? AND reminder_days=?',array_values($key))!==false)return 0;
    $this->db->insert('workspace_document_reminder',$key+['created_at'=>gmdate('Y-m-d H:i:s')]);
    $this->workspace->notify($owner,'Document renewal','A document expires on '.$d['expires_on'].'. Review your private Document Vault.');return 1;
   });}
  }return $sent;
 }
}
