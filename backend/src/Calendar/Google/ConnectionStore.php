<?php
declare(strict_types=1);
namespace App\Calendar\Google;
use Doctrine\DBAL\Connection;
final readonly class ConnectionStore
{
 public function __construct(private Connection $db,private TokenVault $vault) {}
 public function status(int $owner): array {
  $row=$this->db->fetchAssociative('SELECT expires_at,updated_at,scope FROM workspace_google_connection WHERE owner_id=?',[$owner]);
  return $row===false?['connected'=>false]:['connected'=>true,'expiresAt'=>$row['expires_at'].' UTC','updatedAt'=>$row['updated_at'].' UTC','scope'=>$row['scope']];
 }
 public function save(int $owner,string $access,?string $refresh,int $ttl,string $scope): void {
  if ($access===''||strlen($access)>8192||($refresh!==null&&($refresh===''||strlen($refresh)>8192))||$ttl<1||$ttl>86400||$scope!==GoogleConfig::SCOPE) {throw new \InvalidArgumentException('Invalid Google token response');}
  $a=$this->vault->seal($owner,'access',$access);$r=$refresh===null?null:$this->vault->seal($owner,'refresh',$refresh);
  $this->db->executeStatement('INSERT INTO workspace_google_connection (owner_id,access_cipher,refresh_cipher,expires_at,scope,updated_at,revision) VALUES (?,?,?,?,?,?,1) ON DUPLICATE KEY UPDATE access_cipher=?,refresh_cipher=?,expires_at=?,scope=?,updated_at=?,revision=revision+1',[$owner,$a,$r,gmdate('Y-m-d H:i:s',time()+$ttl),$scope,gmdate('Y-m-d H:i:s'),$a,$r,gmdate('Y-m-d H:i:s',time()+$ttl),$scope,gmdate('Y-m-d H:i:s')]);
 }

 public function locked(int $owner,callable $fn): mixed {
  return $this->db->transactional(function()use($owner,$fn):mixed {
   $admin=$this->db->fetchOne('SELECT id FROM portfolio_admin WHERE id=? AND enabled=1 AND workspace_enabled=1 FOR UPDATE',[$owner]);
   if ($admin===false) {throw new \RuntimeException('Workspace unavailable');}
   $row=$this->db->fetchAssociative('SELECT * FROM workspace_google_connection WHERE owner_id=? FOR UPDATE',[$owner]);
   return $fn($row===false?null:$row);
  });
 }
 public function token(int $owner,array $row,string $purpose): ?string {
  $cipher=$row[$purpose.'_cipher']??null;
  return $cipher===null?null:$this->vault->open($owner,$purpose,$cipher);
 }
 public function remove(int $owner): void {
  $this->db->delete('workspace_google_sync_run',['owner_id'=>$owner]);
  $this->db->delete('workspace_google_sync_source',['owner_id'=>$owner]);
  $this->db->delete('workspace_google_event',['owner_id'=>$owner]);
  $this->db->delete('workspace_google_connection',['owner_id'=>$owner]);
  $this->db->delete('workspace_google_oauth_state',['owner_id'=>$owner]);
 }
}
