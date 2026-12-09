<?php
declare(strict_types=1);
namespace App\Calendar\Google;
use Doctrine\DBAL\Connection;
final readonly class GoogleSyncStore
{
 public function __construct(private Connection $db,private ConnectionStore $connections) {}
 public function sources(int $owner):array {
  return $this->db->fetchAllAssociative('SELECT calendar_hash AS id,calendar_id AS calendarId,enabled,revision,next_run_at AS nextRunAt,last_success_at AS lastSuccessAt,failures FROM workspace_google_sync_source WHERE owner_id=? ORDER BY calendar_hash',[$owner]);
 }
 public function select(int $owner,string $calendar):array {
  return $this->connections->locked($owner,function(?array $row)use($owner,$calendar):array {
   if($row===null){throw new \InvalidArgumentException('Google account not connected');}
   $hash=hash('sha256',$calendar);
   $exists=$this->db->fetchOne('SELECT 1 FROM workspace_google_sync_source WHERE owner_id=? AND calendar_hash=?',[$owner,$hash]);
   if($exists===false&&(int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_google_sync_source WHERE owner_id=?',[$owner])>=10){throw new \InvalidArgumentException('Maximum ten selected calendars');}
   $this->db->executeStatement('INSERT INTO workspace_google_sync_source(owner_id,calendar_hash,calendar_id,next_run_at) VALUES(?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE enabled=1,revision=revision+1,next_run_at=UTC_TIMESTAMP(),lease_id=NULL,lease_until=NULL',[$owner,$hash,$calendar]);return $this->sources($owner);
  });
 }
 public function remove(int $owner,string $id):void {
  $this->connections->locked($owner,function(?array $row)use($owner,$id):void {
   $this->db->delete('workspace_google_sync_source',['owner_id'=>$owner,'calendar_hash'=>$id]);
   $this->db->delete('workspace_google_event',['owner_id'=>$owner,'calendar_hash'=>$id]);
   $this->db->delete('workspace_google_sync_run',['owner_id'=>$owner,'calendar_hash'=>$id]);
  });
 }
 public function due():array {
  return $this->db->fetchAllAssociative('SELECT s.owner_id,s.calendar_hash FROM workspace_google_sync_source s JOIN portfolio_admin a ON a.id=s.owner_id AND a.enabled=1 AND a.workspace_enabled=1 JOIN workspace_google_connection c ON c.owner_id=s.owner_id WHERE s.enabled=1 AND s.next_run_at<=UTC_TIMESTAMP() AND (s.lease_until IS NULL OR s.lease_until<=UTC_TIMESTAMP()) ORDER BY s.next_run_at,s.owner_id LIMIT 3');
 }
 public function claim(int $owner,string $id,bool $force):?array {
  return $this->connections->locked($owner,function(?array $connection)use($owner,$id,$force):?array {
   if($connection===null){return null;}
   $row=$this->db->fetchAssociative('SELECT * FROM workspace_google_sync_source WHERE owner_id=? AND calendar_hash=? AND enabled=1 AND (lease_until IS NULL OR lease_until<=UTC_TIMESTAMP())'.($force?'':' AND next_run_at<=UTC_TIMESTAMP()').' FOR UPDATE',[$owner,$id]);
   if($row===false){return null;}
   $lease=bin2hex(random_bytes(16));
   $this->db->update('workspace_google_sync_source',['lease_id'=>$lease,'lease_until'=>gmdate('Y-m-d H:i:s',time()+900)],['owner_id'=>$owner,'calendar_hash'=>$id]);$row['lease_id']=$lease;return $row;
  });
 }
 public function current(int $owner,string $id,string $lease):bool {
  return $this->db->fetchOne('SELECT 1 FROM workspace_google_sync_source WHERE owner_id=? AND calendar_hash=? AND lease_id=? AND lease_until>UTC_TIMESTAMP()',[$owner,$id,$lease])!==false;
 }
 public function finish(int $owner,array $source,?array $stats):void {
  $this->connections->locked($owner,function(?array $connection)use($owner,$source,$stats):void {
   if($connection===null||!$this->current($owner,$source['calendar_hash'],$source['lease_id'])){return;}
   $failures=$stats===null?min(10,(int)$source['failures']+1):0;
   $next=gmdate('Y-m-d H:i:s',time()+($failures===0?1800:min(21600,300*(2**$failures))));
   $data=['failures'=>$failures,'next_run_at'=>$next,'lease_id'=>null,'lease_until'=>null];
   if($stats!==null){$data['last_success_at']=gmdate('Y-m-d H:i:s');}
   $this->db->update('workspace_google_sync_source',$data,['owner_id'=>$owner,'calendar_hash'=>$source['calendar_hash'],'lease_id'=>$source['lease_id']]);
   $this->db->insert('workspace_google_sync_run',['owner_id'=>$owner,'calendar_hash'=>$source['calendar_hash'],'status'=>$stats===null?'failed':'success','created_count'=>$stats['created']??0,'updated_count'=>$stats['updated']??0,'removed_count'=>$stats['removed']??0,'error_code'=>$stats===null?'sync_failed':null,'finished_at'=>gmdate('Y-m-d H:i:s')]);
   $this->db->executeStatement('DELETE FROM workspace_google_sync_run WHERE owner_id=? AND finished_at<UTC_TIMESTAMP()-INTERVAL 30 DAY',[$owner]);
  });
 }
 public function history(int $owner):array {return $this->db->fetchAllAssociative('SELECT id,calendar_hash AS sourceId,status,created_count AS created,updated_count AS updated,removed_count AS removed,error_code AS errorCode,finished_at AS finishedAt FROM workspace_google_sync_run WHERE owner_id=? ORDER BY id DESC LIMIT 50',[$owner]);}
}
