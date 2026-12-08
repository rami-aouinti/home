<?php
declare(strict_types=1);
namespace App\Task\Application;
use App\Workspace\Infrastructure\WorkspaceStore;
use Doctrine\DBAL\Connection;
final readonly class ReminderRunner
{
 public function __construct(private Connection $db,private WorkspaceStore $workspace) {}
 public function run(): int
 {
  $sent=0;
  $owners=$this->db->fetchFirstColumn('SELECT id FROM portfolio_admin WHERE enabled=1 AND workspace_enabled=1 ORDER BY id');
  foreach ($owners as $owner) {
   $owner=(int)$owner;
   $date=(new \DateTimeImmutable('now',new \DateTimeZone($this->workspace->preferences($owner)['preferences']['timezone'])))->format('Y-m-d');
   $ids=$this->db->fetchFirstColumn("SELECT t.id FROM workspace_task t WHERE t.owner_id=? AND t.status<>'done' AND t.due_date IS NOT NULL AND t.reminder_days IS NOT NULL AND DATE_SUB(t.due_date,INTERVAL t.reminder_days DAY)<=? AND NOT EXISTS (SELECT 1 FROM workspace_project p WHERE p.owner_id=t.owner_id AND p.id=t.project_id AND p.archived_at IS NOT NULL) AND NOT EXISTS (SELECT 1 FROM workspace_task_reminder r WHERE r.task_id=t.id AND r.due_date=t.due_date AND r.lead_days=t.reminder_days) ORDER BY t.due_date,t.id LIMIT 100",[$owner,$date]);
   foreach ($ids as $id) {
    $sent+=$this->db->transactional(function () use ($owner,$id,$date): int {
     $t=$this->db->fetchAssociative("SELECT t.* FROM workspace_task t WHERE t.owner_id=? AND t.id=? AND t.status<>'done' AND t.due_date IS NOT NULL AND t.reminder_days IS NOT NULL AND DATE_SUB(t.due_date,INTERVAL t.reminder_days DAY)<=? AND NOT EXISTS (SELECT 1 FROM workspace_project p WHERE p.owner_id=t.owner_id AND p.id=t.project_id AND p.archived_at IS NOT NULL) FOR UPDATE",[$owner,$id,$date]);
     if ($t===false) {return 0;}
     $exists=$this->db->fetchOne('SELECT 1 FROM workspace_task_reminder WHERE task_id=? AND due_date=? AND lead_days=?',[$id,$t['due_date'],$t['reminder_days']]);
     if ($exists!==false) {return 0;}
     $this->db->insert('workspace_task_reminder',['task_id'=>$id,'due_date'=>$t['due_date'],'lead_days'=>$t['reminder_days'],'created_at'=>gmdate('Y-m-d H:i:s')]);
     $this->workspace->notify($owner,'Task deadline',$t['title'].' — due '.$t['due_date']);
     return 1;
    });
   }
  }
  return $sent;
 }
}
