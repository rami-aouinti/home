<?php
declare(strict_types=1);
namespace App\Media\Application;
use App\Media\Infrastructure\Persistence\MediaReadRepository;
final readonly class MediaVersionService
{
 public function __construct(private MediaReadRepository $reads) {}
 public function versions(string $id,int $page=1): ?array
 {
  $item=$this->reads->findActive($id);
  if ($item===null) { return null; }
  $root=$item['root_asset_id']??$id;
  $rows=$this->reads->versionRows($root,$page);
  return ['rootId'=>$root,'items'=>array_slice($rows,0,50),'hasMore'=>count($rows)>50,'page'=>$page];
 }

}
