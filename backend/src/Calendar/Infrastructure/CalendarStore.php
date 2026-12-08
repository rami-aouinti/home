<?php
declare(strict_types=1);
namespace App\Calendar\Infrastructure;
use App\Calendar\Domain\EventRules;
use Doctrine\DBAL\Connection;
final readonly class CalendarStore
{
 public function __construct(private Connection $db) {}
 private function normalize(array $r): array {
  return ['id'=>$r['id'],'title'=>$r['title'],'description'=>$r['description'],'location'=>$r['location'],'category'=>$r['category'],'allDay'=>(bool)$r['all_day'],'startAt'=>$r['start_at']===null?null:str_replace(' ','T',$r['start_at']).'Z','endAt'=>$r['end_at']===null?null:str_replace(' ','T',$r['end_at']).'Z','startDate'=>$r['start_date'],'endDate'=>$r['end_date'],'revision'=>(int)$r['revision']];
 }
 public function list(int $owner,string $from,string $until,\DateTimeZone $zone): array {
  $a=new \DateTimeImmutable(EventRules::date($from),$zone);$b=new \DateTimeImmutable(EventRules::date($until),$zone);
  if ($b<=$a||$a->diff($b)->days>93) {throw new \InvalidArgumentException('Range must be 1–93 days');}
  $utc=new \DateTimeZone('UTC');
  $rows=$this->db->fetchAllAssociative('SELECT * FROM workspace_calendar_event WHERE owner_id=? AND ((all_day=1 AND start_date<? AND end_date>?) OR (all_day=0 AND start_at<? AND end_at>?)) ORDER BY COALESCE(start_at,CAST(start_date AS DATETIME)),id LIMIT 501',[$owner,$until,$from,$b->setTimezone($utc)->format('Y-m-d H:i:s'),$a->setTimezone($utc)->format('Y-m-d H:i:s')]);
  return ['items'=>array_map($this->normalize(...),array_slice($rows,0,500)),'truncated'=>count($rows)>500];
 }
 public function save(int $owner,?string $id,array $body): ?array {
  $data=EventRules::event($body);$now=gmdate('Y-m-d H:i:s');
  return $this->db->transactional(function()use($owner,$id,$body,$data,$now):?array {
   if ($id===null) {$id=bin2hex(random_bytes(16));$this->db->insert('workspace_calendar_event',$data+['id'=>$id,'owner_id'=>$owner,'revision'=>1,'created_at'=>$now,'updated_at'=>$now]);}
   else {$rev=EventRules::revision($body['revision']??null);if ($this->db->update('workspace_calendar_event',$data+['revision'=>$rev+1,'updated_at'=>$now],['owner_id'=>$owner,'id'=>$id,'revision'=>$rev])!==1) {return null;}}
   $r=$this->db->fetchAssociative('SELECT * FROM workspace_calendar_event WHERE owner_id=? AND id=?',[$owner,$id]);return $r===false?null:$this->normalize($r);
  });
 }
 public function delete(int $owner,string $id,int $revision): bool {return $this->db->delete('workspace_calendar_event',['owner_id'=>$owner,'id'=>$id,'revision'=>$revision])===1;}
}
