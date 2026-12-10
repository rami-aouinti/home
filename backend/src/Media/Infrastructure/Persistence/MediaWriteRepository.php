<?php
declare(strict_types=1);
namespace App\Media\Infrastructure\Persistence;
use Doctrine\DBAL\Connection;
final readonly class MediaWriteRepository
{
 public function __construct(private Connection $db) {}
 public function transaction(callable $work): mixed { return $this->db->transactional($work); }
 public function insert(array $row): void { $this->db->insert('portfolio_media',$row); }
 public function updateActive(string $id,array $data): void { $allowed=['favorite','alt_de','alt_en','published','folder_id','filename'];$sets=[];$values=[];foreach ($data as $field=>$value) { if (!in_array($field,$allowed,true)) { throw new \InvalidArgumentException('Invalid media field'); } $sets[]=$field.'=?';$values[]=$value; } if ($sets===[]) { return; } $values[]=$id;$this->db->executeStatement('UPDATE portfolio_media SET '.implode(',',$sets).' WHERE id=? AND deleted_at IS NULL',$values); }
 public function lockActive(string $id): ?array { $row=$this->db->fetchAssociative('SELECT * FROM portfolio_media WHERE id=? AND deleted_at IS NULL FOR UPDATE',[$id]);return $row===false?null:$row; }
 public function lockState(string $id): ?array { $row=$this->db->fetchAssociative('SELECT published,deleted_at FROM portfolio_media WHERE id=? FOR UPDATE',[$id]);return $row===false?null:$row; }
 public function moveLocked(string $id,?string $folder): void { $this->db->update('portfolio_media',['folder_id'=>$folder],['id'=>$id]); }
 public function setDeletedLocked(string $id,?string $date): void { $this->db->update('portfolio_media',['deleted_at'=>$date],['id'=>$id]); }
}
