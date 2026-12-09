<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
final readonly class VaultMetadataRouter {
 public function __construct(private VaultRoutingMode $mode,
  #[Autowire(service:'doctrine.dbal.default_connection')] private Connection $source,
  private VaultReadModel $legacy,private VaultBinaryVersions $legacyVersions,
  private IsolatedVaultReadModel $isolated,private IsolatedVaultRepository $repository){}
 private function isolatedMode():bool {
  if(!$this->mode->isolated())return false;
  // A nonempty legacy ledger requires an explicit migration, not a preview switch.
  foreach(['workspace_vault_quota','workspace_vault_object','workspace_vault_attachment','workspace_vault_selection','workspace_vault_selection_event','workspace_vault_scan_event'] as $table)
   if($this->source->fetchOne('SELECT 1 FROM '.$table.' LIMIT 1')!==false)throw new \RuntimeException('Legacy vault data requires migration');
  return true;
 }
 public function summary(int $owner,string $today):array {
  $isolated=$this->isolatedMode();$data=$this->legacy->summary($owner,$today);
  if($isolated)$data['usage']=$this->isolated->usage($owner);
  $data['repository']=$isolated?'isolated':'legacy';return $data;
 }
 public function list(int $owner,array $data):array {
  if(!$this->isolatedMode())return $data;
  foreach($data['items'] as &$item){
   $view=$this->isolated->attachments($owner,$item['id']);
   $item['attachment_count']=count($view['items']??[]);
  }unset($item);
  return $data;
 }
 public function attachments(int $owner,string $id):?array {
  return $this->isolatedMode()?$this->isolated->attachments($owner,$id):$this->legacy->attachments($owner,$id);
 }
 public function history(int $owner,string $id,int $page):?array {
  return $this->isolatedMode()?$this->isolated->history($owner,$id,$page):$this->legacyVersions->history($owner,$id,$page);
 }
 public function select(int $owner,string $id,string $object,int $revision):?array {
  if(!$this->isolatedMode())return $this->legacyVersions->select($owner,$id,$object,$revision);
  if($this->source->fetchOne('SELECT d.id FROM workspace_document_record d JOIN workspace_vault_document_pin p ON p.owner_id=d.owner_id AND p.document_id=d.id WHERE d.owner_id=? AND d.id=?',[$owner,$id])===false)return null;
  return $this->repository->select($owner,$id,$object,$revision);
 }
}
