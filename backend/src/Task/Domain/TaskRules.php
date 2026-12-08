<?php
declare(strict_types=1);
namespace App\Task\Domain;
final class TaskRules
{
 public const STATUSES=['backlog','todo','in_progress','review','done'];
 public const PRIORITIES=['low','normal','high','urgent'];
 public const COLORS=['mint','blue','violet','amber','rose','slate'];
 public static function text(mixed $v,int $limit,bool $required=false): string
 {
  if (!is_string($v)||strlen($v)>$limit||!preg_match('//u',$v)||($required&&trim($v)==='')) { throw new \InvalidArgumentException('Invalid text field'); }
  return trim($v);
 }
 public static function revision(mixed $v): int
 {
  if (!is_int($v)||$v<1) { throw new \InvalidArgumentException('Revision required'); }return $v;
 }
 public static function id(mixed $v): ?string
 {
  if ($v===null) { return null; }if (!is_string($v)||!preg_match('/^[a-f0-9]{32}$/D',$v)) { throw new \InvalidArgumentException('Invalid identifier'); }return $v;
 }
 public static function date(mixed $v): ?string
 {
  if ($v===null||$v==='') { return null; }
  if (!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)) { throw new \InvalidArgumentException('Invalid date'); }
  [$y,$m,$d]=array_map('intval',explode('-',$v));
  if ($y<1000||!checkdate($m,$d,$y)) { throw new \InvalidArgumentException('Invalid date'); }return $v;
 }
 public static function checklist(mixed $value): array
 {
  if (!is_array($value)||!array_is_list($value)||count($value)>50) { throw new \InvalidArgumentException('Invalid checklist'); }
  $result=[];$seen=[];
  foreach ($value as $item) {
   if (!is_array($item)||!is_bool($item['done']??null)) { throw new \InvalidArgumentException('Invalid checklist item'); }
   $id=self::id($item['id']??null)??bin2hex(random_bytes(16));
   if (isset($seen[$id])) { throw new \InvalidArgumentException('Duplicate checklist item'); }
   $seen[$id]=true;$result[]=['id'=>$id,'title'=>self::text($item['title']??null,200,true),'done'=>$item['done']];
  }
  return $result;
 }
 public static function labels(mixed $value): array
 {
  if (!is_array($value)||!array_is_list($value)||count($value)>12) { throw new \InvalidArgumentException('Invalid labels'); }
  return array_values(array_unique(array_map(static fn($v)=>self::text($v,40,true),$value)));
 }
 public static function task(array $b): array
 {
  if (!in_array($b['status']??null,self::STATUSES,true)||!in_array($b['priority']??null,self::PRIORITIES,true)) { throw new \InvalidArgumentException('Invalid status or priority'); }
  return ['title'=>self::text($b['title']??null,200,true),'description'=>self::text($b['description']??'',10000),'status'=>$b['status'],'priority'=>$b['priority'],'project_id'=>self::id($b['projectId']??null),'due_date'=>self::date($b['dueDate']??null)];
 }
 public static function project(array $b): array
 {
  if (!in_array($b['color']??null,self::COLORS,true)) { throw new \InvalidArgumentException('Invalid project color'); }
  return ['name'=>self::text($b['name']??null,150,true),'description'=>self::text($b['description']??'',4000),'color'=>$b['color']];
 }
}
