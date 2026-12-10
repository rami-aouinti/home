<?php
declare(strict_types=1);
namespace App\Media\Application;
use Doctrine\DBAL\Connection;
use App\Media\Domain\MediaName;
use App\Media\Infrastructure\Persistence\MediaReadRepository;
final readonly class MediaLabelService
{
 public function __construct(private Connection $db,private MediaReadRepository $reads) {}
 public function labels(): array
 {
  return $this->db->fetchAllAssociative('SELECT id,kind,name FROM portfolio_media_label ORDER BY kind,name,id');
 }
 public function createLabel(string $kind,string $name): array
 {
  if (!in_array($kind,['tag','collection'],true)) { throw new \InvalidArgumentException('Invalid label kind'); }
  $name=MediaName::validate($name,100);
  $id=bin2hex(random_bytes(16));
  $this->db->executeStatement('INSERT INTO portfolio_media_label (id,kind,name) VALUES (?,?,?) ON DUPLICATE KEY UPDATE name=name',[$id,$kind,$name]);
  return $this->db->fetchAssociative('SELECT id,kind,name FROM portfolio_media_label WHERE kind=? AND name=?',[$kind,$name]);
 }
 public function assetLabels(string $id): ?array
 {
  if ($this->reads->findActive($id)===null) { return null; }
  return $this->db->fetchAllAssociative('SELECT l.id,l.kind,l.name FROM portfolio_media_label l JOIN portfolio_media_label_link a ON a.label_id=l.id WHERE a.asset_id=? ORDER BY l.kind,l.name',[$id]);
 }
 public function replaceLabels(string $id,array $labels): array
 {
  if (count($labels)>30) { throw new \InvalidArgumentException('Maximum 30 labels'); }
  foreach ($labels as $label) { if (!is_string($label)||!preg_match('/^[a-f0-9]{32}$/D',$label)) { throw new \InvalidArgumentException('Invalid label'); } }
  $labels=array_values(array_unique($labels));sort($labels);
  return $this->db->transactional(function () use ($id,$labels): array {
   if (!$this->db->fetchOne('SELECT 1 FROM portfolio_media WHERE id=? AND deleted_at IS NULL FOR UPDATE',[$id])) { throw new \InvalidArgumentException('Asset not found'); }
   foreach ($labels as $label) { if (!$this->db->fetchOne('SELECT 1 FROM portfolio_media_label WHERE id=?',[$label])) { throw new \InvalidArgumentException('Label not found'); } }
   $this->db->delete('portfolio_media_label_link',['asset_id'=>$id]);
   foreach ($labels as $label) { $this->db->insert('portfolio_media_label_link',['asset_id'=>$id,'label_id'=>$label]); }
   return $this->assetLabels($id)??[];
  });
 }
}
