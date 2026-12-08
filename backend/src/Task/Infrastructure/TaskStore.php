<?php
declare(strict_types=1);
namespace App\Task\Infrastructure;
use App\Task\Domain\TaskRules;
use App\Task\Domain\Recurrence;
use Doctrine\DBAL\Connection;
final readonly class TaskStore
{
 public function __construct(private Connection $db) {}
 public function projects(int $owner): array
 {
  return $this->db->fetchAllAssociative("SELECT p.id,p.name,p.description,p.color,p.revision,p.updated_at,p.archived_at,COUNT(t.id) AS total,COALESCE(SUM(t.status='done'),0) AS completed FROM workspace_project p LEFT JOIN workspace_task t ON t.owner_id=p.owner_id AND t.project_id=p.id WHERE p.owner_id=? GROUP BY p.id,p.name,p.description,p.color,p.revision,p.updated_at,p.archived_at ORDER BY p.archived_at IS NOT NULL,p.name,p.id",[$owner]);
 }
 public function saveProject(int $owner,?string $id,array $body): ?array
 {
  $data=TaskRules::project($body);$now=gmdate('Y-m-d H:i:s');
  if ($id===null) { $id=bin2hex(random_bytes(16));$this->db->insert('workspace_project',$data+['id'=>$id,'owner_id'=>$owner,'created_at'=>$now,'updated_at'=>$now,'revision'=>1]); }
  else {
   $rev=TaskRules::revision($body['revision']??null);
   if ($this->db->executeStatement('UPDATE workspace_project SET name=?,description=?,color=?,updated_at=?,revision=revision+1 WHERE owner_id=? AND id=? AND revision=?',[$data['name'],$data['description'],$data['color'],$now,$owner,$id,$rev])!==1) { return null; }
  }
  return $this->db->fetchAssociative('SELECT id,name,description,color,revision,updated_at,archived_at FROM workspace_project WHERE owner_id=? AND id=?',[$owner,$id])?:null;
 }
 public function archiveProject(int $owner,string $id,int $revision,bool $archive): bool
 {
  return $this->db->executeStatement('UPDATE workspace_project SET archived_at=?,updated_at=UTC_TIMESTAMP(),revision=revision+1 WHERE owner_id=? AND id=? AND revision=?',[$archive?gmdate('Y-m-d H:i:s'):null,$owner,$id,$revision])===1;
 }
 private function decode(array $row): array
 {
  foreach (['checklist','labels'] as $key) { $row[$key]=$row[$key]===null?[]:json_decode($row[$key],true,512,JSON_THROW_ON_ERROR); }
  return $row;
 }
 public function list(int $owner,array $filters,int $page): array
 {
  $where=['t.owner_id=?'];$params=[$owner];
  foreach (['status'=>TaskRules::STATUSES,'priority'=>TaskRules::PRIORITIES] as $key=>$allowed) {
   $v=$filters[$key]??'';if ($v==='') { continue; }if (!in_array($v,$allowed,true)) { throw new \InvalidArgumentException('Invalid filter'); }$where[]='t.'.$key.'=?';$params[]=$v;
  }
  $project=$filters['project']??'';if ($project!=='') { $where[]='t.project_id=?';$params[]=TaskRules::id($project); }
  $q=TaskRules::text($filters['q']??'',200);if ($q!=='') { $where[]='(LOCATE(?,t.title)>0 OR LOCATE(?,t.description)>0)';$params[]=$q;$params[]=$q; }
  $archive=$filters['archive']??'active';
  if (!in_array($archive,['active','archived','all'],true)) { throw new \InvalidArgumentException('Invalid archive filter'); }
  if ($archive!=='all') { $where[]='EXISTS (SELECT 1 FROM workspace_project p2 WHERE p2.owner_id=t.owner_id AND p2.id=t.project_id AND p2.archived_at IS NOT NULL)'.($archive==='active'?'=0':'=1'); }
  $label=$filters['label']??'';if ($label!=='') { $where[]='JSON_CONTAINS(t.labels,JSON_QUOTE(?))';$params[]=TaskRules::text($label,40,true); }
  $due=$filters['due']??'';
  if ($due!=='') {
   $date=TaskRules::date($filters['date']??null);if ($date===null||!in_array($due,['today','upcoming','overdue','none'],true)) { throw new \InvalidArgumentException('Invalid deadline filter'); }
   $where[]="t.status<>'done'";
   if ($due==='none') { $where[]='t.due_date IS NULL'; }
   else { $where[]='t.due_date'.match($due){'today'=>'=','upcoming'=>'>','overdue'=>'<'}.'?';$params[]=$date; }
  }
  $order=match($filters['sort']??'updated') {
   'updated'=>'t.updated_at DESC,t.id DESC',
   'due'=>'t.due_date IS NULL,t.due_date ASC,t.id ASC',
   'priority'=>"FIELD(t.priority,'urgent','high','normal','low'),t.id ASC",
   'title'=>'t.title ASC,t.id ASC',
   default=>throw new \InvalidArgumentException('Invalid sort')
  };
  $condition=implode(' AND ',$where);
  $total=(int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_task t WHERE '.$condition,$params);
  $items=$this->db->fetchAllAssociative("SELECT t.id,t.project_id,t.title,t.description,t.status,t.priority,t.due_date,t.revision,t.updated_at,t.checklist,t.labels,t.recurrence,t.reminder_days,t.next_task_id,p.name AS project_name FROM workspace_task t LEFT JOIN workspace_project p ON p.owner_id=t.owner_id AND p.id=t.project_id WHERE ".$condition." ORDER BY ".$order." LIMIT 50 OFFSET ".(($page-1)*50),$params);
  return ['items'=>array_map($this->decode(...),$items),'total'=>$total,'page'=>$page,'pageSize'=>50];
 }
 private function find(int $owner,string $id): ?array
 {
  $row=$this->db->fetchAssociative('SELECT id,project_id,title,description,status,priority,due_date,revision,updated_at,checklist,labels,recurrence,reminder_days,next_task_id FROM workspace_task WHERE owner_id=? AND id=?',[$owner,$id]);return $row===false?null:$this->decode($row);
 }
 private function event(int $owner,string $id,string $event,string $status): void
 {
  $this->db->insert('workspace_task_event',['owner_id'=>$owner,'task_id'=>$id,'event'=>$event,'status'=>$status,'created_at'=>gmdate('Y-m-d H:i:s')]);
 }
 public function save(int $owner,?string $id,array $body): ?array
 {
  $data=TaskRules::task($body);
  if (array_key_exists('recurrence',$body)||array_key_exists('reminderDays',$body)) { $data+=Recurrence::settings($body); }
  foreach (['checklist','labels'] as $field) { if (array_key_exists($field,$body)) { $data[$field]=json_encode(TaskRules::$field($body[$field]),JSON_THROW_ON_ERROR); } }
  return $this->db->transactional(function () use ($owner,$id,$body,$data): ?array {
   if ($data['project_id']!==null&&$this->db->fetchOne('SELECT id FROM workspace_project WHERE owner_id=? AND id=?',[$owner,$data['project_id']])===false) { throw new \InvalidArgumentException('Unknown project'); }
   $now=gmdate('Y-m-d H:i:s');
   $existing=$id===null?null:$this->find($owner,$id);
   if (($data['recurrence']??$existing['recurrence']??'none')!=='none'&&$data['due_date']===null || (array_key_exists('reminder_days',$data)?$data['reminder_days']:($existing['reminder_days']??null))!==null&&$data['due_date']===null) {throw new \InvalidArgumentException('Automation requires a due date');}
   if ($id===null) {
    $id=bin2hex(random_bytes(16));$this->db->insert('workspace_task',$data+['id'=>$id,'owner_id'=>$owner,'revision'=>1,'created_at'=>$now,'updated_at'=>$now,'completed_at'=>$data['status']==='done'?$now:null]);$event='created';
   } else {
    $rev=TaskRules::revision($body['revision']??null);
    $row=$this->db->fetchAssociative('SELECT status,completed_at,revision FROM workspace_task WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$id]);
    if ($row===false||(int)$row['revision']!==$rev) { return null; }
    $completed=$data['status']==='done'?($row['completed_at']??$now):null;
    $this->db->update('workspace_task',$data+['revision'=>$rev+1,'updated_at'=>$now,'completed_at'=>$completed],['owner_id'=>$owner,'id'=>$id]);$event=$row['status']===$data['status']?'updated':'stage.changed';
   }
   $this->event($owner,$id,$event,$data['status']);if ($data['status']==='done') {$this->spawnNext($owner,$id);}return $this->find($owner,$id);
  });
 }
 public function move(int $owner,string $id,string $status,int $revision): ?array
 {
  if (!in_array($status,TaskRules::STATUSES,true)||$revision<1) { throw new \InvalidArgumentException('Invalid stage or revision'); }
  return $this->db->transactional(function () use ($owner,$id,$status,$revision): ?array {
   $row=$this->db->fetchAssociative('SELECT status,revision FROM workspace_task WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$id]);
   if ($row===false||(int)$row['revision']!==$revision) { return null; }
   if ($row['status']===$status) { return $this->find($owner,$id); }
   $now=gmdate('Y-m-d H:i:s');
   $this->db->update('workspace_task',['status'=>$status,'revision'=>$revision+1,'updated_at'=>$now,'completed_at'=>$status==='done'?$now:null],['owner_id'=>$owner,'id'=>$id]);
   $this->event($owner,$id,'stage.changed',$status);if ($status==='done') {$this->spawnNext($owner,$id);}return $this->find($owner,$id);
  });
 }
 private function spawnNext(int $owner,string $id): void
 {
  $row=$this->db->fetchAssociative('SELECT * FROM workspace_task WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$id]);
  if ($row===false||$row['recurrence']==='none'||$row['due_date']===null||$row['next_task_id']!==null) {return;}
  if ($row['project_id']!==null&&$this->db->fetchOne('SELECT id FROM workspace_project WHERE owner_id=? AND id=? AND archived_at IS NULL',[$owner,$row['project_id']])===false) {return;}
  $date=Recurrence::next($row['due_date'],$row['recurrence']);
  $next=bin2hex(random_bytes(16));$now=gmdate('Y-m-d H:i:s');
  $checks=json_decode($row['checklist']??'[]',true,512,JSON_THROW_ON_ERROR);
  $checks=array_map(static fn(array $c): array=>['id'=>bin2hex(random_bytes(16)),'title'=>$c['title'],'done'=>false],$checks);
  $this->db->insert('workspace_task',['id'=>$next,'owner_id'=>$owner,'project_id'=>$row['project_id'],'title'=>$row['title'],'description'=>$row['description'],'status'=>'todo','priority'=>$row['priority'],'due_date'=>$date,'recurrence'=>$row['recurrence'],'reminder_days'=>$row['reminder_days'],'labels'=>$row['labels'],'checklist'=>json_encode($checks,JSON_THROW_ON_ERROR),'revision'=>1,'created_at'=>$now,'updated_at'=>$now]);
  $this->db->update('workspace_task',['next_task_id'=>$next],['id'=>$id,'owner_id'=>$owner]);
  $this->event($owner,$next,'recurrence.created','todo');
 }
 public function history(int $owner,string $id): ?array
 {
  if ($this->find($owner,$id)===null) { return null; }
  return $this->db->fetchAllAssociative('SELECT event,status,created_at FROM workspace_task_event WHERE owner_id=? AND task_id=? ORDER BY id DESC LIMIT 50',[$owner,$id]);
 }
 public function delete(int $owner,string $id,int $revision): bool { return $this->db->delete('workspace_task',['owner_id'=>$owner,'id'=>$id,'revision'=>$revision])===1; }
 public function dashboard(int $owner,string $date,string $from,string $until): array
 {
  $active=' AND NOT EXISTS (SELECT 1 FROM workspace_project p WHERE p.owner_id=workspace_task.owner_id AND p.id=workspace_task.project_id AND p.archived_at IS NOT NULL)';
  $counts=$this->db->fetchAssociative("SELECT COUNT(*) AS total,COALESCE(SUM(status<>'done'),0) AS open,COALESCE(SUM(status<>'done' AND due_date<?),0) AS overdue,COALESCE(SUM(status<>'done' AND due_date=?),0) AS dueToday,COALESCE(SUM(completed_at>=? AND completed_at<?),0) AS completedToday FROM workspace_task WHERE owner_id=?".$active,[$date,$date,$from,$until,$owner]);
  return ['counts'=>array_map('intval',$counts?:[]),'upcoming'=>$this->db->fetchAllAssociative("SELECT id,title,status,priority,due_date FROM workspace_task WHERE owner_id=? AND status<>'done' AND due_date IS NOT NULL".$active." ORDER BY due_date,id LIMIT 6",[$owner])];
 }
}
