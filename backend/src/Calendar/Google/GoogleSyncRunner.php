<?php
declare(strict_types=1);
namespace App\Calendar\Google;
use App\Workspace\Infrastructure\WorkspaceStore;
final readonly class GoogleSyncRunner
{
 public function __construct(private GoogleConfig $config,private GoogleCalendarImport $import,private GoogleSyncStore $store,private WorkspaceStore $workspace) {}
 public function select(int $owner,string $calendar):array {
  if($calendar===''||strlen($calendar)>1024){throw new \InvalidArgumentException('Invalid calendar');}
  foreach($this->import->calendars($owner) as $item){if($item['id']===$calendar){return $this->store->select($owner,$calendar);}}
  throw new \InvalidArgumentException('Calendar not available');
 }
 public function runOne(int $owner,string $id,bool $force=false):array {
  $this->config->requireEnabled();
  $source=$this->store->claim($owner,$id,$force);
  if($source===null){return ['status'=>'skipped'];}
  $stats=null;
  try {
   $zone=new \DateTimeZone($this->workspace->preferences($owner)['preferences']['timezone']);
   $today=new \DateTimeImmutable('today',$zone);
   $stats=$this->import->import($owner,$source['calendar_id'],$today->modify('-7 days')->format('Y-m-d'),$today->modify('+60 days')->format('Y-m-d'),$source['lease_id']);
  }catch(\Throwable){$this->store->finish($owner,$source,null);return ['status'=>'failed'];}
  $this->store->finish($owner,$source,$stats);return ['status'=>'success']+$stats;
 }
 public function runDue():array {
  if(!$this->config->enabled()){return ['success'=>0,'failed'=>0,'skipped'=>0];}
  $counts=['success'=>0,'failed'=>0,'skipped'=>0];
  foreach($this->store->due() as $row){try{$result=$this->runOne((int)$row['owner_id'],$row['calendar_hash']);$counts[$result['status']]++;}catch(\Throwable){$counts['failed']++;}}
  return $counts;
 }
}
