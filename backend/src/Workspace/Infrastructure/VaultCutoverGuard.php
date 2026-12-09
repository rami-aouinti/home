<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Offline metadata-preview preflight, not a transfer activation certificate. */
final readonly class VaultCutoverGuard {
 public function __construct(
  #[Autowire(service:'doctrine.dbal.default_connection')] private Connection $source,
  private VaultDatabaseBoundary $boundary,private VaultCutoverPlan $plan,
  private VaultRecoveryPlanner $recovery,private VaultTransferGate $gate){}
 public function inspect():array {
  if(PHP_SAPI!=='cli'||getenv('WORKSPACE_VAULT_ENABLED')==='1'||$this->gate->enabled())throw new \RuntimeException('Offline locked mode required');
  $b=$this->boundary->inspect();$p=$this->plan->inspect();$r=$this->recovery->inspect();
  $sourceDenied=false;
  try{$this->source->fetchOne('SELECT 1 FROM workspace_vault.vault_object LIMIT 1');}
  catch(\Doctrine\DBAL\Exception\DriverException $e){
   for($cause=$e;$cause!==null;$cause=$cause->getPrevious()){
    if(in_array((int)$cause->getCode(),[1044,1142,1143],true)){$sourceDenied=true;break;}
   }
  }
  $checks=[
   'targetSchema'=>$b['schemaCorrect'],'targetAccount'=>$b['accountCorrect'],
   'targetLeastPrivilege'=>$b['minimalGrants'],'targetCannotReadPortfolio'=>$b['portfolioReadDenied'],
   'portfolioCannotReadTarget'=>$sourceDenied,'emptyLegacyLedger'=>$p['emptyBinarySource'],
   'emptyTargetLedger'=>$p['emptyTarget'],'consistentLifecycle'=>$r['lifecycle']['missingRegistry']===0&&$r['lifecycle']['orphanRegistry']===0,
   'cleanRecoveryReport'=>!$r['requiresManualReview'],'releaseInterlockClosed'=>!$this->gate->enabled(),
  ];
  return ['checks'=>$checks,'metadataPreviewEligible'=>!in_array(false,$checks,true),'transfersEnabled'=>false,'changesApplied'=>false];
 }
}
