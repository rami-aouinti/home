<?php
declare(strict_types=1);
namespace App\Calendar\Google;
use Doctrine\DBAL\Connection;
final readonly class GoogleImportStore
{
 public function __construct(private Connection $db) {}
 public function replaceWindow(int $owner,string $calendar,array $rows,\DateTimeImmutable $from,\DateTimeImmutable $until): array {
  $hash=hash('sha256',$calendar);$utc=new \DateTimeZone('UTC');
  $a=$from->setTimezone($utc)->format('Y-m-d H:i:s');$b=$until->setTimezone($utc)->format('Y-m-d H:i:s');
  $seen=[];$created=0;$updated=0;
  foreach($rows as $row){
   $external=$row['external_id'];unset($row['external_id']);$key=hash('sha256',$external);if(isset($seen[$key])){continue;}$seen[$key]=true;
   $old=$this->db->fetchOne('SELECT id FROM workspace_google_event WHERE owner_id=? AND calendar_hash=? AND event_hash=?',[$owner,$hash,$key]);
   $data=$row+['calendar_id'=>$calendar,'external_id'=>$external,'synced_at'=>gmdate('Y-m-d H:i:s')];
   if($old===false){$this->db->insert('workspace_google_event',$data+['id'=>bin2hex(random_bytes(16)),'owner_id'=>$owner,'calendar_hash'=>$hash,'event_hash'=>$key]);$created++;}
   else {$this->db->update('workspace_google_event',$data,['id'=>$old,'owner_id'=>$owner]);$updated++;}
  }
  // Do not infer deletions from a bounded window: moved events and revoked access need reconciliation in 03E.4.
  return ['created'=>$created,'updated'=>$updated,'received'=>count($seen),'from'=>$a.' UTC','until'=>$b.' UTC'];
 }
 public function list(int $owner,string $from,string $until,\DateTimeZone $zone): array {
  $utc=new \DateTimeZone('UTC');$a=(new \DateTimeImmutable($from,$zone))->setTimezone($utc)->format('Y-m-d H:i:s');$b=(new \DateTimeImmutable($until,$zone))->setTimezone($utc)->format('Y-m-d H:i:s');
  $rows=$this->db->fetchAllAssociative('SELECT * FROM workspace_google_event WHERE owner_id=? AND ((all_day=1 AND start_date<? AND end_date>?) OR (all_day=0 AND start_at<? AND end_at>?)) ORDER BY COALESCE(start_at,CAST(start_date AS DATETIME)),id LIMIT 501',[$owner,$until,$from,$b,$a]);
  return ['items'=>array_map(static fn(array $e):array=>['id'=>'google-'.$e['id'],'source'=>'google','title'=>$e['title'],'description'=>'','location'=>'','category'=>'google','allDay'=>(bool)$e['all_day'],'startDate'=>$e['start_date'],'endDate'=>$e['end_date'],'startAt'=>$e['start_at']===null?null:str_replace(' ','T',$e['start_at']).'Z','endAt'=>$e['end_at']===null?null:str_replace(' ','T',$e['end_at']).'Z','revision'=>0],array_slice($rows,0,500)),'truncated'=>count($rows)>500];
 }
}
