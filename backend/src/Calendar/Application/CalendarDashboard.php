<?php
declare(strict_types=1);
namespace App\Calendar\Application;
use App\Workspace\Application\DashboardContributor;
use App\Workspace\Infrastructure\WorkspaceStore;
final readonly class CalendarDashboard implements DashboardContributor
{
 public function __construct(private UnifiedSchedule $schedule,private WorkspaceStore $workspace) {}
 public function key(): string {return 'calendar';}
 public function read(int $owner,\DateTimeImmutable $from,\DateTimeImmutable $until): array {
  $zone=new \DateTimeZone($this->workspace->preferences($owner)['preferences']['timezone']);
  $day=$from->setTimezone($zone);$tomorrow=$until->setTimezone($zone);
  $result=$this->schedule->read($owner,$day->format('Y-m-d'),$day->modify('+7 days')->format('Y-m-d'),$zone);
  $today=array_filter($result['items'],static function(array $e)use($day,$tomorrow):bool {
   return $e['allDay']?$e['startDate']<$tomorrow->format('Y-m-d')&&$e['endDate']>$day->format('Y-m-d'):new \DateTimeImmutable($e['startAt'])<$tomorrow&&new \DateTimeImmutable($e['endAt'])>$day;
  });
  $brief=static fn(array $e):array=>array_intersect_key($e,array_flip(['id','title','source','category','allDay','startDate','startAt','opportunityId']));
  return ['today'=>array_map($brief,array_values(array_slice($today,0,10))),'todayCount'=>count($today),'upcoming'=>array_map($brief,array_slice($result['items'],0,10)),'truncated'=>$result['truncated']];
 }
}
