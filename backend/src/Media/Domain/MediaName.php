<?php
declare(strict_types=1);
namespace App\Media\Domain;

final class MediaName
{
 public static function validate(string $name,int $limit): string
 {
  $name=trim($name);
  if ($name===''||strlen($name)>$limit||!preg_match('//u',$name)||preg_match('/[\x00-\x1f\x7f]/',$name)||str_contains($name,'/')||str_contains($name,'\\')||in_array($name,['.','..'],true)) { throw new \InvalidArgumentException('Invalid name'); }
  return $name;
 }

}
