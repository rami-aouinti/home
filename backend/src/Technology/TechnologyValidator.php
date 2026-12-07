<?php
declare(strict_types=1);
namespace App\Technology;
final class TechnologyValidator
{
 private function id(mixed $value,array &$ids): string
 {
  if (!is_string($value)||!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$value)||isset($ids[$value])) { throw new \InvalidArgumentException('Invalid or duplicate ID'); }
  $ids[$value]=true; return $value;
 }
 private function name(mixed $value): string
 {
  if (!is_string($value)||trim($value)===''||strlen($value)>120) { throw new \InvalidArgumentException('Invalid name'); }
  return trim($value);
 }
 private function flag(mixed $value): bool
 {
  if (!is_bool($value)) { throw new \InvalidArgumentException('Invalid boolean'); } return $value;
 }
 public function normalize(array $data): array
 {
  $categories=$data['categories']??null; $ids=[]; $result=[];
  if (!is_array($categories)||!array_is_list($categories)||count($categories)>40) { throw new \InvalidArgumentException('Invalid categories'); }
  foreach ($categories as $category) {
   if (!is_array($category)) { throw new \InvalidArgumentException('Invalid category'); }
   $entry=['id'=>$this->id($category['id']??null,$ids),'name'=>$this->name($category['name']??null),'visible'=>$this->flag($category['visible']??null),'technologies'=>[]];
   $technologies=$category['technologies']??null;
   if (!is_array($technologies)||!array_is_list($technologies)||count($technologies)>100) { throw new \InvalidArgumentException('Invalid technologies'); }
   foreach ($technologies as $tech) {
    if (!is_array($tech)) { throw new \InvalidArgumentException('Invalid technology'); }
    $logo=$tech['logoUrl']??null;
    if (!is_string($logo)||strlen($logo)>255||($logo!==''&&!preg_match('~^/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)$~iD',$logo))) { throw new \InvalidArgumentException('Invalid local logo path'); }
    $level=$tech['level']??null;
    if ($level!==null&&!in_array($level,['beginner','intermediate','advanced','expert'],true)) { throw new \InvalidArgumentException('Invalid level'); }
    $years=$tech['years']??null;
    if ($years!==null&&(!(is_int($years)||is_float($years))||$years<0||$years>70)) { throw new \InvalidArgumentException('Invalid years'); }
    $entry['technologies'][]=['id'=>$this->id($tech['id']??null,$ids),'name'=>$this->name($tech['name']??null),'logoUrl'=>$logo,'level'=>$level,'years'=>$years,'featured'=>$this->flag($tech['featured']??null),'visible'=>$this->flag($tech['visible']??null)];
   }
   $result[]=$entry;
  }
  return ['categories'=>$result];
 }
}
