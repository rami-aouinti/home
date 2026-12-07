<?php
declare(strict_types=1);
namespace App\Career;
final class CareerValidator
{
 public function normalize(array $data): array
 {
  $result=[]; $ids=[];
  foreach (['experience','education','certifications'] as $group) {
   $items=$data[$group]??null;
   if (!is_array($items)||!array_is_list($items)||count($items)>100) { throw new \InvalidArgumentException("Invalid collection: ".$group); }
   $result[$group]=[];
   foreach ($items as $item) {
    if (!is_array($item)) { throw new \InvalidArgumentException('Invalid item'); }
    $id=$item['id']??null;
    if (!is_string($id)||!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$id)||isset($ids[$id])) { throw new \InvalidArgumentException('Invalid or duplicate item ID'); }
    $ids[$id]=true; $entry=['id'=>$id];
    foreach (['organization'=>200,'title'=>200,'period'=>120,'logoUrl'=>255] as $key=>$max) {
     $value=$item[$key]??null;
     if (!is_string($value)||strlen($value)>$max||(($key==='organization'||$key==='title')&&trim($value)==='')) { throw new \InvalidArgumentException('Invalid '.$key); }
     $entry[$key]=trim($value);
    }
    if ($entry['logoUrl']!==''&&!preg_match('~^/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:png|jpg|jpeg|webp)$~iD',$entry['logoUrl'])) { throw new \InvalidArgumentException('Logo must be a local image path'); }
    $lines=$item['description']??null;
    if (!is_array($lines)||!array_is_list($lines)||count($lines)>30) { throw new \InvalidArgumentException('Invalid description'); }
    foreach ($lines as $line) { if (!is_string($line)||strlen($line)>2000||trim($line)==='') { throw new \InvalidArgumentException('Invalid description line'); } }
    if (!is_bool($item['visible']??null)) { throw new \InvalidArgumentException('Visibility must be boolean'); }
    $entry['description']=array_map('trim',$lines); $entry['visible']=$item['visible'];
    $result[$group][]=$entry;
   }
  }
  return $result;
 }
}
