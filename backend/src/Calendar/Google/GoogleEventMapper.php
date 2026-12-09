<?php
declare(strict_types=1);
namespace App\Calendar\Google;
use App\Calendar\Domain\EventRules;
final class GoogleEventMapper
{
 public static function map(array $raw): ?array {
  if (($raw['status']??null)==='cancelled') {return null;}
  $id=$raw['id']??null;if(!is_string($id)||$id===''||strlen($id)>1024){throw new \InvalidArgumentException('Invalid external event ID');}
  $start=$raw['start']??[];$end=$raw['end']??[];
  if (!is_array($start)||!is_array($end)) {throw new \InvalidArgumentException('Invalid external event dates');}
  $title=$raw['summary']??'Busy';if(!is_string($title)||trim($title)===''){$title='Busy';}
  $title=mb_strcut($title,0,200,'UTF-8');
  $allDay=isset($start['date'],$end['date']);
  $row=['title'=>$title,'category'=>'other','allDay'=>$allDay,'description'=>'','location'=>''];
  if($allDay){$row+=['startDate'=>$start['date'],'endDate'=>$end['date']];}
  else {
   $utc=new \DateTimeZone('UTC');
   foreach (['startAt'=>$start['dateTime']??null,'endAt'=>$end['dateTime']??null] as $k=>$v) {
    if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D',$v)){throw new \InvalidArgumentException('External timestamp requires explicit offset');}
    EventRules::date(substr($v,0,10));$d=new \DateTimeImmutable($v);$errors=\DateTimeImmutable::getLastErrors();if($errors!==false&&($errors['warning_count']||$errors['error_count'])){throw new \InvalidArgumentException('Invalid external timestamp');}
    $row[$k]=$d->setTimezone($utc)->format('Y-m-d\TH:i:s\Z');
   }
  }
  return ['external_id'=>$id]+EventRules::event($row);
 }
}
