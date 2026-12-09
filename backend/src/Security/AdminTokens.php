<?php
declare(strict_types=1);
namespace App\Security;
use App\Workspace\Infrastructure\SecurityAudit;
use Doctrine\DBAL\Connection;
final readonly class AdminTokens
{
 public const TTL=1800;
 public function __construct(private Connection $db,private SecurityAudit $audit) {}
 public function issue(AdminUser $user,int $ttl=self::TTL): string
 {
  if(!in_array($ttl,[self::TTL,28800,604800],true))throw new \InvalidArgumentException('Invalid session duration');
  $token=bin2hex(random_bytes(32));
  $this->db->transactional(function () use ($token,$user,$ttl): void {
   $this->db->executeStatement('DELETE FROM portfolio_admin_token WHERE expires_at<=UTC_TIMESTAMP()');
   $this->db->insert('portfolio_admin_token',['token_hash'=>hash('sha256',$token),'session_id'=>bin2hex(random_bytes(16)),'admin_id'=>$user->id,'created_at'=>gmdate('Y-m-d H:i:s'),'expires_at'=>gmdate('Y-m-d H:i:s',time()+$ttl)]);
   $this->audit->record($user->id,'session.created');
  });
  return $token;
 }
 public function remaining(string $token):int
 {
  if(!preg_match('/^[a-f0-9]{64}$/D',$token))return 0;
  return max(0,(int)$this->db->fetchOne('SELECT TIMESTAMPDIFF(SECOND,UTC_TIMESTAMP(),t.expires_at) FROM portfolio_admin_token t JOIN portfolio_admin a ON a.id=t.admin_id WHERE t.token_hash=? AND t.expires_at>UTC_TIMESTAMP() AND a.enabled=1',[hash('sha256',$token)]));
 }
 public function identifier(string $token): ?string
 {
  if (!preg_match('/^[a-f0-9]{64}$/D',$token)) { return null; }
  $email=$this->db->fetchOne('SELECT a.email FROM portfolio_admin_token t JOIN portfolio_admin a ON a.id=t.admin_id WHERE t.token_hash=? AND t.expires_at>UTC_TIMESTAMP() AND a.enabled=1',[hash('sha256',$token)]);
  return $email===false?null:(string)$email;
 }
 public function revoke(string $token): void
 {
  $this->db->transactional(function () use ($token): void {
   $hash=hash('sha256',$token);
   $owner=$this->db->fetchOne('SELECT admin_id FROM portfolio_admin_token WHERE token_hash=? FOR UPDATE',[$hash]);
   if ($owner!==false) { $this->db->delete('portfolio_admin_token',['token_hash'=>$hash]);$this->audit->record((int)$owner,'session.logout'); }
  });
 }
 public function sessions(int $owner,string $token): array
 {
  $rows=$this->db->fetchAllAssociative('SELECT session_id,created_at,expires_at,token_hash FROM portfolio_admin_token WHERE admin_id=? AND expires_at>UTC_TIMESTAMP() ORDER BY created_at DESC,session_id DESC',[$owner]);
  $hash=hash('sha256',$token);
  return array_map(static fn(array $r): array=>['id'=>$r['session_id'],'createdAt'=>$r['created_at'],'expiresAt'=>$r['expires_at'],'current'=>hash_equals($r['token_hash'],$hash)],$rows);
 }
 public function revokeSession(int $owner,string $id): bool
 {
  return $this->db->transactional(function () use ($owner,$id): bool {
   $count=$this->db->delete('portfolio_admin_token',['admin_id'=>$owner,'session_id'=>$id]);
   if ($count===1) { $this->audit->record($owner,'session.revoked'); }
   return $count===1;
  });
 }
 public function revokeOthers(int $owner,string $token): int
 {
  return $this->db->transactional(function () use ($owner,$token): int {
   $count=$this->db->executeStatement('DELETE FROM portfolio_admin_token WHERE admin_id=? AND token_hash<>?',[$owner,hash('sha256',$token)]);
   $this->audit->record($owner,'sessions.revoked');
   return $count;
  });
 }
}
