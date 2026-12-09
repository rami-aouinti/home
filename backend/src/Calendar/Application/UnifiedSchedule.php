<?php
declare(strict_types=1);
namespace App\Calendar\Application;
use App\Calendar\Infrastructure\CalendarStore;
use Doctrine\DBAL\Connection;
final readonly class UnifiedSchedule
{
 public function __construct(private CalendarStore $calendar,private Connection $db,private \App\Calendar\Google\GoogleImportStore $google) {}
 public function read(int $owner,string $from,string $until,\DateTimeZone $zone): array {
  $result=$this->calendar->list($owner,$from,$until,$zone);
  $tasks=$this->db->fetchAllAssociative("SELECT t.id,t.title,t.due_date,t.priority,t.status FROM workspace_task t WHERE t.owner_id=? AND t.status<>'done' AND t.due_date>=? AND t.due_date<? AND NOT EXISTS (SELECT 1 FROM workspace_project p WHERE p.owner_id=t.owner_id AND p.id=t.project_id AND p.archived_at IS NOT NULL) ORDER BY t.due_date,t.id LIMIT 501",[$owner,$from,$until]);
  $external=$this->google->list($owner,$from,$until,$zone);
  $items=array_merge($result['items'],$external['items']);
  foreach (array_slice($tasks,0,500) as $t) {
   $items[]=['id'=>'task-'.$t['id'],'source'=>'task','taskId'=>$t['id'],'title'=>$t['title'],'description'=>'Task deadline · '.$t['priority'],'location'=>'','category'=>'task','allDay'=>true,'startDate'=>$t['due_date'],'endDate'=>(new \DateTimeImmutable($t['due_date']))->modify('+1 day')->format('Y-m-d'),'startAt'=>null,'endAt'=>null,'revision'=>0];
  }
  usort($items,static function(array $a,array $b)use($zone):int {
   $key=static fn(array $e):string=>$e['allDay']?$e['startDate'].'T00:00:00':(new \DateTimeImmutable($e['startAt']))->setTimezone($zone)->format('Y-m-d\TH:i:s');
   return [$key($a),$a['id']]<=>[$key($b),$b['id']];
  });
  return ['items'=>array_slice($items,0,500),'truncated'=>$result['truncated']||$external['truncated']||count($tasks)>500||count($items)>500];
 }
 public function opportunities(string $query): array {
  if (strlen($query)>200||!preg_match('//u',$query)) {throw new \InvalidArgumentException('Invalid opportunity search');}
  return $this->db->fetchAllAssociative("SELECT id,company,role,status FROM portfolio_opportunity WHERE (LOCATE(?,company)>0 OR LOCATE(?,role)>0 OR ?='') ORDER BY updated_at DESC,id DESC LIMIT 50",[$query,$query,$query]);
 }
}
