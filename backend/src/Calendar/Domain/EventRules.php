<?php
declare(strict_types=1);
namespace App\Calendar\Domain;
final class EventRules
{
 public const CATEGORIES=['personal','career','administration','development','health','other'];
 private static function text(mixed $v,int $limit,bool $required=false): string {
  if (!is_string($v)||strlen($v)>$limit||!preg_match('//u',$v)||($required&&trim($v)==='')) {throw new \InvalidArgumentException('Invalid text field');}return trim($v);
 }
 public static function date(mixed $v): string {
  if (!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)) {throw new \InvalidArgumentException('Invalid calendar date');}
  [$y,$m,$d]=array_map('intval',explode('-',$v));if ($y<1900||$y>2100||!checkdate($m,$d,$y)) {throw new \InvalidArgumentException('Invalid calendar date');}return $v;
 }
 public static function instant(mixed $v): \DateTimeImmutable {
  if (!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$v)) {throw new \InvalidArgumentException('UTC timestamp required');}
  self::date(substr($v,0,10));
  $d=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$v,new \DateTimeZone('UTC'));
  if ($d===false||$d->format('Y-m-d\TH:i:s\Z')!==$v) {throw new \InvalidArgumentException('Invalid timestamp');}return $d;
 }
 public static function revision(mixed $v): int {if (!is_int($v)||$v<1) {throw new \InvalidArgumentException('Revision required');}return $v;}
 public static function event(array $b): array {
  if (!is_bool($b['allDay']??null)||!in_array($b['category']??null,self::CATEGORIES,true)) {throw new \InvalidArgumentException('Invalid event type or category');}
  $data=['title'=>self::text($b['title']??null,200,true),'description'=>self::text($b['description']??'',8000),'location'=>self::text($b['location']??'',250),'category'=>$b['category'],'all_day'=>(int)$b['allDay'],'start_at'=>null,'end_at'=>null,'start_date'=>null,'end_date'=>null];
  if ($b['allDay']) {
   $from=self::date($b['startDate']??null);$until=self::date($b['endDate']??null);
   if ($until<=$from) {throw new \InvalidArgumentException('End date must be after start date');}
   $data['start_date']=$from;$data['end_date']=$until;
  } else {
   $from=self::instant($b['startAt']??null);$until=self::instant($b['endAt']??null);
   if ($until<=$from) {throw new \InvalidArgumentException('End time must be after start time');}
   $data['start_at']=$from->format('Y-m-d H:i:s');$data['end_at']=$until->format('Y-m-d H:i:s');
  }return $data;
 }
}
