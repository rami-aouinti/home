<?php
declare(strict_types=1);
namespace App\Workspace\Application;
use App\Workspace\Domain\ModuleCatalog;
use App\Workspace\Infrastructure\WorkspaceStore;
use App\Recruiter\RecruiterStore;
final readonly class WorkspaceOverview
{
 public function __construct(private WorkspaceStore $store,private RecruiterStore $recruiter,private MissionControl $mission) {}
 public function read(int $owner): array
 {
  $stats=$this->recruiter->stats();
  $counts=array_column($stats['opportunities'],'total','status');
  $inbox=array_column($stats['inbox'],'total','status');
  $notifications=$this->store->notifications($owner);
  return ['modules'=>ModuleCatalog::MODULES,'settings'=>$this->store->preferences($owner),'metrics'=>['applications'=>array_sum(array_intersect_key($counts,array_flip(['new','applied','interview','offer']))),'interviews'=>(int)($counts['interview']??0),'recruiterMessages'=>(int)($inbox['new']??0),'notifications'=>$notifications['unread']],'notifications'=>$notifications,'mission'=>$this->mission->read($owner)];
 }
}
