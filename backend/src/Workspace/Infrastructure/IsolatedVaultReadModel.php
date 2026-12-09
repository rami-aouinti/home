<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Compatible metadata projection for future routing. Never exposes bytes, paths or key versions. */
final readonly class IsolatedVaultReadModel {
 public function __construct(
  #[Autowire(service:'doctrine.dbal.default_connection')] private Connection $source,
  private IsolatedVaultRepository $repository
 ){}
 private function exists(int $owner,string $document):bool {
  return $this->source->fetchOne('SELECT id FROM workspace_document_record WHERE owner_id=? AND id=?',[$owner,$document])!==false;
 }
 private function pinned(int $owner,string $document):bool {
  return $this->source->fetchOne('SELECT document_id FROM workspace_vault_document_pin WHERE owner_id=? AND document_id=?',[$owner,$document])!==false;
 }
 public function usage(int $owner):array{return $this->repository->usage($owner);}
 public function attachments(int $owner,string $document):?array {
  if(!$this->exists($owner,$document))return null;
  if(!$this->pinned($owner,$document))return ['items'=>[],'selection'=>['revision'=>0,'activeId'=>null],'transfersEnabled'=>false];
  $rows=$this->repository->objects($owner,$document);
  return ['items'=>array_map(static fn(array $r):array=>['id'=>$r['id'],'version'=>(int)$r['version_no'],'mime'=>$r['mime'],'scanState'=>$r['scan_state'],'scannedAt'=>$r['scanned_at'],'scanAttempts'=>(int)$r['scan_attempts'],'storageState'=>$r['state'],'bytes'=>(int)$r['size_bytes'],'createdAt'=>$r['created_at'],'downloadEnabled'=>false],$rows),'selection'=>$this->repository->selection($owner,$document),'transfersEnabled'=>false];
 }
 public function history(int $owner,string $document,int $page):?array {
  if(!$this->exists($owner,$document))return null;
  if(!$this->pinned($owner,$document))return ['items'=>[],'total'=>0,'page'=>$page];
  return $this->repository->history($owner,$document,$page);
 }
}
