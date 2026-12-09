<?php
declare(strict_types=1);
namespace App\Calendar\Google;
use App\Calendar\Domain\EventRules;
use App\Workspace\Infrastructure\WorkspaceStore;
final readonly class GoogleCalendarImport
{
 public function __construct(private GoogleAuthorization $auth,private GoogleCalendarClient $client,private ConnectionStore $connections,private GoogleImportStore $store,private WorkspaceStore $workspace,private GoogleSyncStore $sync) {}
 public function calendars(int $owner): array {return $this->client->calendars($this->auth->accessToken($owner));}
 public function import(int $owner,string $calendar,string $from,string $until,?string $lease=null): array {
  if($calendar===''||strlen($calendar)>1024){throw new \InvalidArgumentException('Invalid calendar');}
  $zone=new \DateTimeZone($this->workspace->preferences($owner)['preferences']['timezone']);
  $a=new \DateTimeImmutable(EventRules::date($from),$zone);$b=new \DateTimeImmutable(EventRules::date($until),$zone);
  if($b<=$a||$a->diff($b)->days>93){throw new \InvalidArgumentException('Import window must be 1–93 days');}
  $token=$this->auth->accessToken($owner);
  $snapshot=$this->connections->locked($owner,fn(?array $row):array=>$row??throw new \RuntimeException('Connection missing'));
  if(!hash_equals($this->connections->token($owner,$snapshot,'access')??'',$token)){throw new \RuntimeException('Connection changed; retry');}
  $allowed=false;foreach($this->client->calendars($token) as $item){if($item['id']===$calendar){$allowed=true;break;}}
  if(!$allowed){throw new \InvalidArgumentException('Calendar not available');}
  $rows=[];foreach($this->client->events($token,$calendar,$a,$b) as $raw){$row=GoogleEventMapper::map($raw);if($row!==null){$rows[]=$row;}}
  return $this->connections->locked($owner,function(?array $row)use($owner,$snapshot,$calendar,$rows,$a,$b,$lease):array {
   if($row===null||!hash_equals($snapshot['access_cipher'],$row['access_cipher'])){throw new \RuntimeException('Connection changed; retry');}
   if($lease!==null&&!$this->sync->current($owner,hash('sha256',$calendar),$lease)){throw new \RuntimeException('Sync lease changed');}
   return $this->store->replaceWindow($owner,$calendar,$rows,$a,$b);
  });
 }
}
