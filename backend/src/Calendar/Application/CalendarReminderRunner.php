<?php
declare(strict_types=1);
namespace App\Calendar\Application;
use App\Workspace\Infrastructure\WorkspaceStore;
use Doctrine\DBAL\Connection;
final readonly class CalendarReminderRunner
{
 public function __construct(private Connection $db,private WorkspaceStore $workspace) {}
 public function run(): int {
  $ids=$this->db->fetchFirstColumn("SELECT e.id FROM workspace_calendar_event e JOIN portfolio_admin a ON a.id=e.owner_id AND a.enabled=1 AND a.workspace_enabled=1 WHERE e.reminder_at<=UTC_TIMESTAMP() AND e.reminder_at>=UTC_TIMESTAMP()-INTERVAL 1 DAY AND NOT EXISTS (SELECT 1 FROM workspace_calendar_reminder r WHERE r.event_id=e.id AND r.reminder_at=e.reminder_at) ORDER BY e.reminder_at,e.id LIMIT 100");
  $count=0;
  foreach ($ids as $id) {$count+=$this->db->transactional(function()use($id):int {
   $e=$this->db->fetchAssociative("SELECT e.* FROM workspace_calendar_event e JOIN portfolio_admin a ON a.id=e.owner_id AND a.enabled=1 AND a.workspace_enabled=1 WHERE e.id=? AND e.reminder_at<=UTC_TIMESTAMP() AND e.reminder_at>=UTC_TIMESTAMP()-INTERVAL 1 DAY FOR UPDATE",[$id]);
   if ($e===false||$this->db->fetchOne('SELECT 1 FROM workspace_calendar_reminder WHERE event_id=? AND reminder_at=?',[$id,$e['reminder_at']])!==false) {return 0;}
   $this->db->insert('workspace_calendar_reminder',['event_id'=>$id,'reminder_at'=>$e['reminder_at'],'created_at'=>gmdate('Y-m-d H:i:s')]);
   $this->workspace->notify((int)$e['owner_id'],'Calendar reminder',$e['title'].' — '.($e['all_day']?$e['start_date']:$e['start_at'].' UTC'));return 1;
  });}return $count;
 }
}
