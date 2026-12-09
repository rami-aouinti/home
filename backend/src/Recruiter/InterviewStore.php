<?php
declare(strict_types=1);
namespace App\Recruiter;
use Doctrine\DBAL\Connection;
use App\Calendar\Domain\EventRules;
final readonly class InterviewStore {
 public function __construct(private Connection $db,private \App\Calendar\Infrastructure\CalendarStore $calendar){}
 private function normalize(array $row):array{$row['checklist']=$row['checklist']===null?[]:json_decode($row['checklist'],true,32,JSON_THROW_ON_ERROR);return $row;}
 public function list(int $owner,int $page,string $status):array {
  if($status!==''&&!in_array($status,InterviewRules::STATUSES,true))throw new \InvalidArgumentException('Invalid status');
  $where='i.owner_id=?';$params=[$owner];if($status!==''){$where.=' AND i.status=?';$params[]=$status;}
  return ['items'=>array_map($this->normalize(...),$this->db->fetchAllAssociative('SELECT i.*,o.company,o.role FROM workspace_interview i LEFT JOIN portfolio_opportunity o ON o.id=i.opportunity_id WHERE '.$where.' ORDER BY i.interview_date IS NULL,i.interview_date DESC,i.id LIMIT 30 OFFSET '.(($page-1)*30),$params)),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_interview i WHERE '.$where,$params),'page'=>$page,'pageSize'=>30];
 }
 public function save(int $owner,?string $id,array $body):?array {
  $data=InterviewRules::validate($body);$now=gmdate('Y-m-d H:i:s');
  return $this->db->transactional(function()use($owner,$id,$body,$data,$now):?array{
   if($data['opportunity_id']!==null&&$this->db->fetchOne('SELECT id FROM portfolio_opportunity WHERE id=? FOR SHARE',[$data['opportunity_id']])===false)throw new \InvalidArgumentException('Application not found');
   if($id===null){$id=bin2hex(random_bytes(16));$this->db->insert('workspace_interview',$data+['id'=>$id,'owner_id'=>$owner,'revision'=>1,'created_at'=>$now,'updated_at'=>$now]);}
   else{$rev=EventRules::revision($body['revision']??null);if($this->db->update('workspace_interview',$data+['revision'=>$rev+1,'updated_at'=>$now],['id'=>$id,'owner_id'=>$owner,'revision'=>$rev])!==1)return null;}
   $row=$this->db->fetchAssociative('SELECT i.*,o.company,o.role FROM workspace_interview i LEFT JOIN portfolio_opportunity o ON o.id=i.opportunity_id WHERE i.owner_id=? AND i.id=?',[$owner,$id]);return $row===false?null:$this->normalize($row);
  });
 }
 public function schedule(int $owner,string $id,array $body,\DateTimeZone $zone):?array {
  $revision=EventRules::revision($body['revision']??null);
  return $this->db->transactional(function()use($owner,$id,$body,$zone,$revision):?array{
   $row=$this->db->fetchAssociative('SELECT * FROM workspace_interview WHERE id=? AND owner_id=? FOR UPDATE',[$id,$owner]);
   if($row===false||(int)$row['revision']!==$revision)return null;
   if($row['calendar_event_id']!==null)throw new \InvalidArgumentException('Interview already has a calendar appointment');
   if($row['status']!=='planned')throw new \InvalidArgumentException('Only planned interviews can be scheduled');
   $start=EventRules::instant($body['startAt']??null);$end=EventRules::instant($body['endAt']??null);
   if($end<=$start||$end->getTimestamp()-$start->getTimestamp()>86400)throw new \InvalidArgumentException('Invalid interview duration');
   $event=$this->calendar->save($owner,null,['title'=>$row['title'],'description'=>'','location'=>$body['location']??'','category'=>'career','allDay'=>false,'startAt'=>$start->format('Y-m-d\\TH:i:s\\Z'),'endAt'=>$end->format('Y-m-d\\TH:i:s\\Z'),'opportunityId'=>$row['opportunity_id'],'reminderMinutes'=>$body['reminderMinutes']??null],$zone);
   if($event===null)throw new \RuntimeException('Calendar creation failed');
   $this->db->update('workspace_interview',['calendar_event_id'=>$event['id'],'interview_date'=>$start->setTimezone($zone)->format('Y-m-d'),'revision'=>$revision+1,'updated_at'=>gmdate('Y-m-d H:i:s')],['id'=>$id,'owner_id'=>$owner,'revision'=>$revision]);
   return $event;
  });
 }
 public function delete(int $owner,string $id,int $revision):bool{return $this->db->delete('workspace_interview',['owner_id'=>$owner,'id'=>$id,'revision'=>$revision])===1;}
}
