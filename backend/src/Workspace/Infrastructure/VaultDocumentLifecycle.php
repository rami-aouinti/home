<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Staging coordinator. Source row lock always precedes target transaction.
 * A durable source pin prevents metadata deletion even after a target commit
 * followed by a process crash. No automatic unpin or transfer activation.
 */
final readonly class VaultDocumentLifecycle {
 public function __construct(
  #[Autowire(service:'doctrine.dbal.default_connection')] private Connection $source,
  #[Autowire(service:'doctrine.dbal.vault_connection')] private Connection $target
 ){}
 public function register(int $owner,string $document):bool {
  if($owner<1||!preg_match('/^[a-f0-9]{32}$/D',$document))throw new \InvalidArgumentException('Invalid identity');
  if(getenv('WORKSPACE_VAULT_ENABLED')==='1')throw new \RuntimeException('Transfers must remain disabled');
  if($this->source->isTransactionActive()||$this->target->isTransactionActive())throw new \LogicException('Independent transactions required');
  if($this->source->fetchOne('SELECT DATABASE()')!=='portfolio'||$this->target->fetchOne('SELECT DATABASE()')!=='workspace_vault')throw new \RuntimeException('Unexpected database boundary');
  // Commit pin FIRST. A failure afterwards retains the pin; retry is idempotent.
  $pinned=$this->source->transactional(function()use($owner,$document):bool{
   if($this->source->fetchOne('SELECT id FROM workspace_document_record WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$document])===false)return false;
   $this->source->executeStatement('INSERT INTO workspace_vault_document_pin (owner_id,document_id,created_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE document_id=document_id',[$owner,$document,gmdate('Y-m-d H:i:s')]);
   return true;
  });
  if(!$pinned)return false;
  $this->target->transactional(function()use($owner,$document):void{
   $this->target->executeStatement('INSERT INTO vault_document (owner_id,document_id) VALUES (?,?) ON DUPLICATE KEY UPDATE document_id=document_id',[$owner,$document]);
  });
  return true;
 }
 public function inspect():array {
  if($this->source->fetchOne('SELECT DATABASE()')!=='portfolio'||$this->target->fetchOne('SELECT DATABASE()')!=='workspace_vault')throw new \RuntimeException('Unexpected database boundary');
  $pins=0;$missing=0;$orphan=0;$cursorOwner=0;$cursorId='';
  do{
   $rows=$this->source->fetchAllAssociative('SELECT owner_id,document_id FROM workspace_vault_document_pin WHERE owner_id>? OR (owner_id=? AND document_id>?) ORDER BY owner_id,document_id LIMIT 100',[$cursorOwner,$cursorOwner,$cursorId]);
   foreach($rows as $row){$cursorOwner=(int)$row['owner_id'];$cursorId=$row['document_id'];$pins++;if($this->target->fetchOne('SELECT 1 FROM vault_document WHERE owner_id=? AND document_id=?',[$cursorOwner,$cursorId])===false)$missing++;}
  }while(count($rows)===100);
  $cursorOwner=0;$cursorId='';$registered=0;
  do{
   $rows=$this->target->fetchAllAssociative('SELECT owner_id,document_id FROM vault_document WHERE owner_id>? OR (owner_id=? AND document_id>?) ORDER BY owner_id,document_id LIMIT 100',[$cursorOwner,$cursorOwner,$cursorId]);
   foreach($rows as $row){$cursorOwner=(int)$row['owner_id'];$cursorId=$row['document_id'];$registered++;if($this->source->fetchOne('SELECT 1 FROM workspace_vault_document_pin WHERE owner_id=? AND document_id=?',[$cursorOwner,$cursorId])===false)$orphan++;}
  }while(count($rows)===100);
  return ['pins'=>$pins,'registered'=>$registered,'missingRegistry'=>$missing,'orphanRegistry'=>$orphan,'transfersEnabled'=>false];
 }
}
