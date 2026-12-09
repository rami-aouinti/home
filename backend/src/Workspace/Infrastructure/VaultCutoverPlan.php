<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Read-only inventory of both schemas. No credential escalation, writes or automatic cutover. */
final readonly class VaultCutoverPlan {
 private const SOURCE=['workspace_vault_quota','workspace_vault_object','workspace_vault_attachment','workspace_vault_selection','workspace_vault_selection_event','workspace_vault_scan_event'];
 private const TARGET=['vault_document','vault_quota','vault_object','vault_selection','vault_selection_event','vault_scan_event'];
 public function __construct(#[Autowire(service:'doctrine.dbal.default_connection')] private Connection $source,#[Autowire(service:'doctrine.dbal.vault_connection')] private Connection $target){}
 public function inspect():array {
  if(getenv('WORKSPACE_VAULT_ENABLED')==='1')throw new \RuntimeException('Transfers must remain disabled');
  if($this->target->fetchOne('SELECT DATABASE()')!=='workspace_vault')throw new \RuntimeException('Unexpected target schema');
  if($this->source->fetchOne('SELECT DATABASE()')!=='portfolio')throw new \RuntimeException('Unexpected source schema');
  $source=[];$target=[];
  foreach(self::SOURCE as $table)$source[$table]=(int)$this->source->fetchOne('SELECT COUNT(*) FROM '.$table);
  foreach(self::TARGET as $table)$target[$table]=(int)$this->target->fetchOne('SELECT COUNT(*) FROM '.$table);
  $documents=(int)$this->source->fetchOne('SELECT COUNT(*) FROM workspace_document_record');
  $unattached=(int)$this->source->fetchOne('SELECT COUNT(*) FROM workspace_vault_object o LEFT JOIN workspace_vault_attachment a ON a.owner_id=o.owner_id AND a.object_id=o.id WHERE a.object_id IS NULL');
  $pending=(int)$this->source->fetchOne("SELECT COUNT(*) FROM workspace_vault_object WHERE state='pending'");
  return ['inventoryRecords'=>$documents,'source'=>$source,'target'=>$target,'unattached'=>$unattached,'pending'=>$pending,'emptyBinarySource'=>array_sum($source)===0,'emptyTarget'=>array_sum($target)===0,'repositoriesMigrated'=>false,'transfersEnabled'=>false];
 }
}
