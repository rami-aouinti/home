<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
/** Reservation ledger; all pending and committed objects count against quota. No HTTP access. */
final readonly class VaultQuota {
 public const MAX_BYTES=104857600;
 public const MAX_OBJECTS=200;
 public function __construct(private Connection $db){}
 public function reserve(int $owner,string $id,int $bytes,int $version):void {
  if($owner<1||!preg_match('/^[a-f0-9]{32}$/D',$id)||$bytes<1||$bytes>VaultCrypto::MAX_BYTES||$version<1||$version>9999)throw new \InvalidArgumentException('Invalid vault reservation');
  $this->db->transactional(function()use($owner,$id,$bytes,$version):void{
   $this->db->executeStatement('INSERT IGNORE INTO workspace_vault_quota (owner_id) VALUES (?)',[$owner]);
   $n=$this->db->executeStatement('UPDATE workspace_vault_quota SET reserved_bytes=reserved_bytes+?,reserved_objects=reserved_objects+1 WHERE owner_id=? AND reserved_bytes<=? AND reserved_objects<?',[$bytes,$owner,self::MAX_BYTES-$bytes,self::MAX_OBJECTS]);
   if($n!==1)throw new \InvalidArgumentException('Vault quota exceeded');
   $this->db->insert('workspace_vault_object',['id'=>$id,'owner_id'=>$owner,'size_bytes'=>$bytes,'key_version'=>$version,'state'=>'pending','created_at'=>gmdate('Y-m-d H:i:s')]);
  });
 }
 public function commit(int $owner,string $id):bool{return $this->db->update('workspace_vault_object',['state'=>'committed'],['owner_id'=>$owner,'id'=>$id,'state'=>'pending'])===1;}
 public function releasePending(int $owner,string $id):bool{
  return $this->db->transactional(function()use($owner,$id):bool{
   $this->db->fetchOne('SELECT owner_id FROM workspace_vault_quota WHERE owner_id=? FOR UPDATE',[$owner]);
   $row=$this->db->fetchAssociative("SELECT size_bytes FROM workspace_vault_object WHERE owner_id=? AND id=? AND state='pending' FOR UPDATE",[$owner,$id]);
   if($row===false)return false;
   $this->db->delete('workspace_vault_object',['owner_id'=>$owner,'id'=>$id,'state'=>'pending']);
   if($this->db->executeStatement('UPDATE workspace_vault_quota SET reserved_bytes=reserved_bytes-?,reserved_objects=reserved_objects-1 WHERE owner_id=? AND reserved_bytes>=? AND reserved_objects>0',[$row['size_bytes'],$owner,$row['size_bytes']])!==1)throw new \RuntimeException('Vault quota ledger inconsistent');
   return true;
  });
 }
 public function usage(int $owner):array{
  $r=$this->db->fetchAssociative('SELECT reserved_bytes,reserved_objects FROM workspace_vault_quota WHERE owner_id=?',[$owner]);
  return ['bytes'=>(int)($r['reserved_bytes']??0),'objects'=>(int)($r['reserved_objects']??0),'maxBytes'=>self::MAX_BYTES,'maxObjects'=>self::MAX_OBJECTS];
 }
}
