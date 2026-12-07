<?php
declare(strict_types=1);
namespace App\Translation;
final class TranslationValidator
{
 public function normalize(array $data): array
 {
  $labels=$data['labels']??null;
  if (!is_array($labels)||!array_is_list($labels)||count($labels)>500) { throw new \InvalidArgumentException('Invalid labels'); }
  $seen=[]; $result=[];
  foreach ($labels as $item) {
   if (!is_array($item)) { throw new \InvalidArgumentException('Invalid label'); }
   $key=$item['key']??null; $value=$item['value']??null;
   if (!is_string($key)||!preg_match('/^[a-zA-Z][a-zA-Z0-9_.-]{0,119}$/D',$key)||isset($seen[$key])) { throw new \InvalidArgumentException('Invalid or duplicate label key'); }
   if (!is_string($value)||strlen($value)>2000) { throw new \InvalidArgumentException('Invalid label value'); }
   $seen[$key]=true; $result[]=['key'=>$key,'value'=>trim($value)];
  }
  return ['labels'=>$result];
 }
}
