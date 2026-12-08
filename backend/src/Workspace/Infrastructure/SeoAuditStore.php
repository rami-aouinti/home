<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
final readonly class SeoAuditStore
{
 public function __construct(private Connection $db) {}
 public function list(int $owner): array
 {
  $rows=$this->db->fetchAllAssociative('SELECT id,created_at,payload FROM workspace_seo_audit WHERE owner_id=? ORDER BY created_at DESC,id DESC LIMIT 50',[$owner]);
  return array_map(static function(array $row):array {
   $checks=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
   return ['id'=>$row['id'],'checkedAt'=>str_replace(' ','T',$row['created_at']).'Z','checks'=>$checks,'passed'=>count(array_filter($checks,static fn(array $c):bool=>$c['ok'])),'total'=>count($checks),'source'=>'browser'];
  },$rows);
 }
 public function save(int $owner,array $checks): ?array
 {
  return $this->db->transactional(function()use($owner,$checks):?array{
   // A bounded history and server timestamps; no external URLs or credentials are accepted.
   if ((int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_seo_audit WHERE owner_id=? AND created_at>=UTC_TIMESTAMP()-INTERVAL 1 MINUTE',[$owner])>=5) {return null;}
   $id=bin2hex(random_bytes(16));
   $this->db->insert('workspace_seo_audit',['id'=>$id,'owner_id'=>$owner,'created_at'=>gmdate('Y-m-d H:i:s'),'payload'=>json_encode($checks,JSON_THROW_ON_ERROR)]);
   $this->db->executeStatement('DELETE FROM workspace_seo_audit WHERE owner_id=? AND id NOT IN (SELECT id FROM (SELECT id FROM workspace_seo_audit WHERE owner_id=? ORDER BY created_at DESC,id DESC LIMIT 50) AS keep_rows)',[$owner,$owner]);
   return $this->list($owner);
  });
 }
}
