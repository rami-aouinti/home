<?php
declare(strict_types=1);
namespace App\Media\Infrastructure;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class MediaStorage
{
 public const TYPES=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
 public function __construct(#[Autowire('%kernel.project_dir%/var/media')] private string $root) {}
 public function ensureRoot(): void
 {
  if (is_link($this->root)||(!is_dir($this->root)&&!mkdir($this->root,0700,true)&&!is_dir($this->root))) {
   throw new \RuntimeException('Media storage unavailable');
  }
 }
 public function path(string $id,string $suffix): string
 {
  if (!preg_match('/^[a-f0-9]{32}$/D',$id)||!in_array($suffix,['.jpg','.png','.webp','.pdf','-thumb.webp'],true)) {
   throw new \InvalidArgumentException('Invalid media storage key');
  }
  return $this->root.'/'.$id.$suffix;
 }
 public function readable(string $path): bool
 {
  return !is_link($this->root)&&!is_link($path)&&is_file($path)&&is_readable($path);
 }
 public function copy(string $from,string $to): void
 {
  if (!$this->readable($from)||file_exists($to)||is_link($to)||!copy($from,$to)||!chmod($to,0600)) {
   throw new \RuntimeException('Media copy failed');
  }
 }
}
