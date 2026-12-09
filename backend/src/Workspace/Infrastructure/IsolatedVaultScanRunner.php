<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Internal isolated worker; deliberately not scheduled or exposed by CLI yet. */
final readonly class IsolatedVaultScanRunner {
 public function __construct(
  #[Autowire(service:'doctrine.dbal.vault_connection')] private Connection $db,
  private IsolatedVaultRepository $repository,
  private VaultStorage $storage,
  private VaultFilePolicy $policy,
  private VaultMalwareScanner $scanner
 ){}
 public function run():array {
  if(getenv('WORKSPACE_VAULT_ENABLED')!=='1'||getenv('WORKSPACE_VAULT_ISOLATED_INTERNAL')!=='1'||getenv('WORKSPACE_VAULT_SCAN_ENABLED')!=='1')return ['status'=>'disabled'];
  // Same server-wide lock as legacy worker. Never run two scanners concurrently.
  if((int)$this->db->fetchOne("SELECT GET_LOCK('portfolio_vault_scan',0)")!==1)return ['status'=>'busy'];
  try {
   $r=$this->db->fetchAssociative("SELECT id,owner_id,document_id,key_version,size_bytes,mime FROM vault_object WHERE state='committed' AND (scan_state='quarantined' OR (scan_state='error' AND (scanned_at IS NULL OR scanned_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR))) OR (scan_state='cleared' AND (scanned_at IS NULL OR scanned_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 DAY)))) ORDER BY COALESCE(scanned_at,created_at),id LIMIT 1");
   if($r===false)return ['status'=>'empty'];
   $owner=(int)$r['owner_id'];$verdict='error';
   try {
    $bytes=$this->storage->read($owner,$r['id'],(int)$r['key_version']);
    $meta=$this->policy->inspect($bytes);
    if($meta['size']===(int)$r['size_bytes']&&$meta['mime']===$r['mime'])$verdict=$this->scanner->scan($bytes);
    unset($bytes);
   }catch(\Throwable){$verdict='error';}
   return ['status'=>$this->repository->recordVerdict($owner,$r['document_id'],$r['id'],$verdict)?$verdict:'skipped'];
  }finally{$this->db->fetchOne("SELECT RELEASE_LOCK('portfolio_vault_scan')");}
 }
}
