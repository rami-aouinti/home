<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use App\Workspace\Domain\Preferences;
use Doctrine\DBAL\Connection;
final readonly class WorkspaceStore
{
 public function __construct(private Connection $db) {}
 public function preferences(int $owner): array
 {
  $row=$this->db->fetchAssociative('SELECT payload,revision FROM workspace_preferences WHERE owner_id=?',[$owner]);
  return $row===false?['preferences'=>Preferences::DEFAULTS,'revision'=>0]:['preferences'=>(json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR)+Preferences::DEFAULTS),'revision'=>(int)$row['revision']];
 }
 public function save(int $owner,int $revision,array $preferences): ?array
 {
  $json=json_encode($preferences,JSON_THROW_ON_ERROR);
  if ($revision===0) {
   $count=$this->db->executeStatement('INSERT IGNORE INTO workspace_preferences (owner_id,payload,revision,updated_at) VALUES (?,?,1,UTC_TIMESTAMP())',[$owner,$json]);
  } else {
   $count=$this->db->executeStatement('UPDATE workspace_preferences SET payload=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE owner_id=? AND revision=?',[$json,$owner,$revision]);
  }
  return $count===1?$this->preferences($owner):null;
 }
 public function notifications(int $owner): array
 {
  return ['items'=>$this->db->fetchAllAssociative('SELECT id,title,message,created_at,read_at FROM workspace_notification WHERE owner_id=? ORDER BY created_at DESC,id DESC LIMIT 50',[$owner]),'unread'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_notification WHERE owner_id=? AND read_at IS NULL',[$owner])];
 }
 public function notify(int $owner,string $title,string $message): string
 {
  if (trim($title)===''||strlen($title)>180||strlen($message)>1000||!preg_match('//u',$title)||!preg_match('//u',$message)) { throw new \InvalidArgumentException('Invalid notification'); }
  $id=bin2hex(random_bytes(16));
  $this->db->insert('workspace_notification',['id'=>$id,'owner_id'=>$owner,'title'=>$title,'message'=>$message,'created_at'=>gmdate('Y-m-d H:i:s')]);
  return $id;
 }
 public function read(int $owner,string $id): bool
 {
  if ($this->db->fetchOne('SELECT id FROM workspace_notification WHERE owner_id=? AND id=?',[$owner,$id])===false) { return false; }
  $this->db->executeStatement('UPDATE workspace_notification SET read_at=COALESCE(read_at,UTC_TIMESTAMP()) WHERE owner_id=? AND id=?',[$owner,$id]);
  return true;
 }
 public function readAll(int $owner): void { $this->db->executeStatement('UPDATE workspace_notification SET read_at=UTC_TIMESTAMP() WHERE owner_id=? AND read_at IS NULL',[$owner]); }
}
