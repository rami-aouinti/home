<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
final readonly class SecurityAudit
{
 public function __construct(private Connection $db) {}
 public function record(int $owner,string $event): void
 {
  if (!in_array($event,['session.created','session.revoked','sessions.revoked','session.logout','preferences.updated','notification.test','notification.read','notifications.read_all'],true)) { throw new \InvalidArgumentException('Unknown security event'); }
  $this->db->insert('workspace_security_audit',['owner_id'=>$owner,'event'=>$event,'created_at'=>gmdate('Y-m-d H:i:s')]);
 }
 public function latest(int $owner): array
 {
  return $this->db->fetchAllAssociative('SELECT event,created_at FROM workspace_security_audit WHERE owner_id=? ORDER BY id DESC LIMIT 100',[$owner]);
 }
}
