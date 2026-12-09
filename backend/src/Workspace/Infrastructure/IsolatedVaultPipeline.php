<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Internal staging pipeline. No HTTP, CLI mutation or production routing. */
final readonly class IsolatedVaultPipeline {
 public function __construct(
  #[Autowire(service:'doctrine.dbal.default_connection')] private Connection $source,
  private IsolatedVaultRepository $repository,
  private VaultStorage $storage,
  private VaultFilePolicy $policy
 ){}
 private function assertPinned(int $owner,string $document):void {
  if($this->source->isTransactionActive())throw new \LogicException('Independent transactions required');
  if($owner<1||!preg_match('/^[a-f0-9]{32}$/D',$document))throw new \InvalidArgumentException('Invalid identity');
  if($this->source->fetchOne("SELECT d.id FROM workspace_document_record d JOIN workspace_vault_document_pin p ON p.owner_id=d.owner_id AND p.document_id=d.id WHERE d.owner_id=? AND d.id=? AND d.status<>'archived'",[$owner,$document])===false)throw new \InvalidArgumentException('Registered active document required');
 }
 private function enabled():void {
  if(getenv('WORKSPACE_VAULT_ENABLED')!=='1'||getenv('WORKSPACE_VAULT_ISOLATED_INTERNAL')!=='1')throw new \RuntimeException('Isolated pipeline disabled');
 }
 public function ingest(int $owner,string $document,string $bytes):string {
  $this->enabled();$this->assertPinned($owner,$document);
  $meta=$this->policy->inspect($bytes);$version=$this->storage->activeVersion();$id=bin2hex(random_bytes(16));
  $this->repository->reserve($owner,$document,$id,$meta['size'],$version,$meta['mime']);
  // Failed publication or verification deliberately retains the pending ledger entry.
  $this->storage->putReserved($owner,$id,$bytes,$version);
  $verified=$this->storage->read($owner,$id,$version);
  if(!hash_equals(hash('sha256',$bytes,true),hash('sha256',$verified,true)))throw new \RuntimeException('Published object mismatch');
  unset($verified);
  if(!$this->repository->commit($owner,$document,$id))throw new \RuntimeException('Object commit failed');
  return $id;
 }
 public function readCleared(int $owner,string $document,string $id):array {
  $this->enabled();$this->assertPinned($owner,$document);
  $row=$this->repository->object($owner,$document,$id);
  if($row===null||$row['state']!=='committed'||$row['scan_state']!=='cleared')throw new \InvalidArgumentException('Object unavailable');
  $scan=$row['scanned_at'];
  if(!is_string($scan)||$scan<gmdate('Y-m-d H:i:s',time()-86400)||$scan>gmdate('Y-m-d H:i:s'))throw new \InvalidArgumentException('Fresh scan required');
  $bytes=$this->storage->read($owner,$id,(int)$row['key_version']);$meta=$this->policy->inspect($bytes);
  if($meta['size']!==(int)$row['size_bytes']||$meta['mime']!==$row['mime'])throw new \RuntimeException('Object metadata mismatch');
  return ['bytes'=>$bytes,'mime'=>$meta['mime'],'extension'=>$meta['extension']];
 }
}
