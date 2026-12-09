<?php
declare(strict_types=1);
namespace App\Recruiter;
use Doctrine\DBAL\Connection;
use App\Workspace\Infrastructure\WorkspaceStore;
final readonly class FollowUpRunner {
 public function __construct(private Connection $db,private WorkspaceStore $workspace){}
 public function run():int {
  $sent=0;
  // Legacy CRM is shared. Only the single enabled workspace owner receives reminders.
  // Multi-owner CRM notifications require explicit ownership before activation.
  $owners=$this->db->fetchFirstColumn('SELECT id FROM portfolio_admin WHERE enabled=1 AND workspace_enabled=1 ORDER BY id LIMIT 2');
  if(count($owners)!==1)return 0;
  $owner=(int)$owners[0];
  $date=(new \DateTimeImmutable('now',new \DateTimeZone($this->workspace->preferences($owner)['preferences']['timezone'])))->format('Y-m-d');
  $ids=$this->db->fetchFirstColumn("SELECT o.id FROM portfolio_opportunity o WHERE o.status IN ('new','applied','interview','offer') AND o.follow_up_date<=? AND NOT EXISTS (SELECT 1 FROM workspace_career_reminder r WHERE r.owner_id=? AND r.opportunity_id=o.id AND r.follow_up_date=o.follow_up_date) ORDER BY o.follow_up_date,o.id LIMIT 50",[$date,$owner]);
  foreach($ids as $id){$sent+=$this->db->transactional(function()use($id,$owner,$date):int{
   $o=$this->db->fetchAssociative("SELECT company,role,follow_up_date FROM portfolio_opportunity WHERE id=? AND status IN ('new','applied','interview','offer') AND follow_up_date<=? FOR UPDATE",[$id,$date]);
   if($o===false)return 0;
   if($this->db->fetchOne('SELECT 1 FROM workspace_career_reminder WHERE owner_id=? AND opportunity_id=? AND follow_up_date=?',[$owner,$id,$o['follow_up_date']])!==false)return 0;
   $this->db->insert('workspace_career_reminder',['owner_id'=>$owner,'opportunity_id'=>$id,'follow_up_date'=>$o['follow_up_date'],'created_at'=>gmdate('Y-m-d H:i:s')]);
   $this->workspace->notify($owner,'Application follow-up',$o['company'].' — '.$o['role'].' · due '.$o['follow_up_date']);
   return 1;
  });}
  return $sent;
 }
}
