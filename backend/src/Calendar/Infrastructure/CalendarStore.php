<?php
declare(strict_types=1);
namespace App\Calendar\Infrastructure;
use App\Calendar\Domain\EventRules;
use App\Calendar\Domain\EventAutomation;
use Doctrine\DBAL\Connection;
final readonly class CalendarStore
{
 public function __construct(private Connection $db) {}
 private function normalize(array $r): array {
  return ['id'=>$r['id'],'title'=>$r['title'],'description'=>$r['description'],'location'=>$r['location'],'category'=>$r['category'],'allDay'=>(bool)$r['all_day'],'startAt'=>$r['start_at']===null?null:str_replace(' ','T',$r['start_at']).'Z','endAt'=>$r['end_at']===null?null:str_replace(' ','T',$r['end_at']).'Z','startDate'=>$r['start_date'],'endDate'=>$r['end_date'],'revision'=>(int)$r['revision'],'source'=>'calendar','opportunityId'=>$r['opportunity_id'],'seriesId'=>$r['series_id'],'reminderMinutes'=>$r['reminder_minutes']===null?null:(int)$r['reminder_minutes']];
 }
 public function list(int $owner,string $from,string $until,\DateTimeZone $zone): array {
  $a=new \DateTimeImmutable(EventRules::date($from),$zone);$b=new \DateTimeImmutable(EventRules::date($until),$zone);
  if ($b<=$a||$a->diff($b)->days>93) {throw new \InvalidArgumentException('Range must be 1–93 days');}
  $utc=new \DateTimeZone('UTC');
  $rows=$this->db->fetchAllAssociative('SELECT * FROM workspace_calendar_event WHERE owner_id=? AND ((all_day=1 AND start_date<? AND end_date>?) OR (all_day=0 AND start_at<? AND end_at>?)) ORDER BY COALESCE(start_at,CAST(start_date AS DATETIME)),id LIMIT 501',[$owner,$until,$from,$b->setTimezone($utc)->format('Y-m-d H:i:s'),$a->setTimezone($utc)->format('Y-m-d H:i:s')]);
  return ['items'=>array_map($this->normalize(...),array_slice($rows,0,500)),'truncated'=>count($rows)>500];
 }
 public function save(int $owner,?string $id,array $body,\DateTimeZone $zone): ?array {
  $data=EventRules::event($body);
  if (array_key_exists('opportunityId',$body)) {
   $op=$body['opportunityId'];
   if ($op!==null&&(!is_string($op)||!preg_match('/^[a-f0-9]{32}$/D',$op)||$data['category']!=='career')) {throw new \InvalidArgumentException('Invalid interview association');}
   $data['opportunity_id']=$op;
  } elseif ($data['category']!=='career') {$data['opportunity_id']=null;}
  $now=gmdate('Y-m-d H:i:s');
  return $this->db->transactional(function()use($owner,$id,$body,$data,$now,$zone):?array {
   if (($data['opportunity_id']??null)!==null&&$this->db->fetchOne('SELECT id FROM portfolio_opportunity WHERE id=? FOR SHARE',[$data['opportunity_id']])===false) {throw new \InvalidArgumentException('Unknown recruiter opportunity');}
   if ($id===null) {
    $rows=EventAutomation::occurrences($data,$body,$zone);$series=count($rows)>1?bin2hex(random_bytes(16)):null;
    foreach ($rows as $row) {$key=bin2hex(random_bytes(16));$id??=$key;$this->db->insert('workspace_calendar_event',$row+['id'=>$key,'owner_id'=>$owner,'series_id'=>$series,'revision'=>1,'created_at'=>$now,'updated_at'=>$now]);}
   } else {
    $rev=EventRules::revision($body['revision']??null);
    $existing=$this->db->fetchAssociative('SELECT reminder_minutes,revision FROM workspace_calendar_event WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$id]);
    if ($existing===false||(int)$existing['revision']!==$rev) {return null;}
    if (($body['repeat']??'none')!=='none') {throw new \InvalidArgumentException('Recurrence is configured only when creating a series');}
    $minutes=array_key_exists('reminderMinutes',$body)?$body['reminderMinutes']:($existing['reminder_minutes']===null?null:(int)$existing['reminder_minutes']);
    $this->db->update('workspace_calendar_event',$data+EventAutomation::reminder($data,$minutes,$zone)+['revision'=>$rev+1,'updated_at'=>$now],['owner_id'=>$owner,'id'=>$id,'revision'=>$rev]);
   }
   $r=$this->db->fetchAssociative('SELECT * FROM workspace_calendar_event WHERE owner_id=? AND id=?',[$owner,$id]);return $r===false?null:$this->normalize($r);
  });
 }
 public function delete(int $owner,string $id,int $revision): bool {return $this->db->delete('workspace_calendar_event',['owner_id'=>$owner,'id'=>$id,'revision'=>$revision])===1;}
}
