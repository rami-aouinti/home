<?php
declare(strict_types=1);
namespace App\Security;
use Doctrine\DBAL\Connection;
final readonly class AdminTokens
{
 public const TTL = 1800;
 public function __construct(private Connection $db) {}
 public function issue(AdminUser $user): string
 {
  $token=bin2hex(random_bytes(32));
  $this->db->executeStatement('DELETE FROM portfolio_admin_token WHERE expires_at <= UTC_TIMESTAMP()');
  $this->db->insert('portfolio_admin_token',['token_hash'=>hash('sha256',$token),'admin_id'=>$user->id,'expires_at'=>gmdate('Y-m-d H:i:s',time()+self::TTL)]);
  return $token;
 }
 public function identifier(string $token): ?string
 {
  if (!preg_match('/^[a-f0-9]{64}$/D',$token)) { return null; }
  $email=$this->db->fetchOne('SELECT a.email FROM portfolio_admin_token t JOIN portfolio_admin a ON a.id=t.admin_id WHERE t.token_hash=? AND t.expires_at>UTC_TIMESTAMP() AND a.enabled=1',[hash('sha256',$token)]);
  return $email === false ? null : (string)$email;
 }
 public function revoke(string $token): void
 {
  $this->db->delete('portfolio_admin_token',['token_hash'=>hash('sha256',$token)]);
 }
}
