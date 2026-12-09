<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Offline diagnostics: no repair, clearance, deletion or quota changes. */
final readonly class VaultRecoveryPlanner {
 public function __construct(#[Autowire(service:'doctrine.dbal.vault_connection')] private Connection $db,private IsolatedVaultIntegrityAudit $audit,private VaultDocumentLifecycle $lifecycle){}
 public function inspect():array {
  if(getenv('WORKSPACE_VAULT_ENABLED')==='1')throw new \RuntimeException('Disable transfers before planning recovery');
  $lifecycle=$this->lifecycle->inspect();
  $integrity=$this->audit->run(false);
  $aged=(int)$this->db->fetchOne("SELECT COUNT(*) FROM vault_object WHERE state='pending' AND created_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR)");
  $versionMismatches=(int)$this->db->fetchOne('SELECT COUNT(*) FROM vault_document d JOIN (SELECT owner_id,document_id,MAX(version_no) AS v FROM vault_object GROUP BY owner_id,document_id) o ON o.owner_id=d.owner_id AND o.document_id=d.document_id WHERE d.next_version<=o.v');
  return ['lifecycle'=>$lifecycle,'integrity'=>$integrity,'agedPending'=>$aged,'versionCounterMismatches'=>$versionMismatches,'requiresManualReview'=>$aged>0||$versionMismatches>0||$lifecycle['missingRegistry']>0||$lifecycle['orphanRegistry']>0||$integrity['storageUnavailable']||$integrity['quotaMismatches']>0||$integrity['pending']>0||$integrity['missing']>0||$integrity['invalid']>0||$integrity['orphanObjects']>0||$integrity['temporaryFiles']>0,'changesApplied'=>false];
 }
}
