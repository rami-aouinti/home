<?php
declare(strict_types=1);
namespace App\Workspace\Application;
use App\Workspace\Infrastructure\WorkspaceStore;
use App\Workspace\Infrastructure\SecurityAudit;
use App\Task\Application\TaskDashboard;
final readonly class MissionControl
{
 public function __construct(private WorkspaceStore $store,private CareerDashboard $career,private SecurityAudit $audit,private TaskDashboard $tasks,private \App\Calendar\Application\CalendarDashboard $calendar) {}
 public function read(int $owner): array
 {
  $timezone=$this->store->preferences($owner)['preferences']['timezone'];
  $zone=new \DateTimeZone($timezone);
  $now=new \DateTimeImmutable('now',$zone);
  $from=$now->setTime(0,0);
  $until=$from->modify('+1 day');
  $utc=new \DateTimeZone('UTC');
  $sections=[];
  foreach ([$this->career,$this->tasks,$this->calendar] as $contributor) {
   $sections[$contributor->key()]=$contributor->read($owner,$from->setTimezone($utc),$until->setTimezone($utc));
  }
  return ['date'=>$from->format('Y-m-d'),'timezone'=>$timezone,'generatedAt'=>$now->format(DATE_ATOM),'sections'=>$sections,'securityActivity'=>array_slice($this->audit->latest($owner),0,5)];
 }
}
