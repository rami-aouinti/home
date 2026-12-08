<?php
declare(strict_types=1);
namespace App\Calendar\Domain;
final class EventAutomation
{
 public static function reminder(array $event,mixed $minutes,\DateTimeZone $zone): array {
  if ($minutes!==null&&(!is_int($minutes)||$minutes<0||$minutes>10080)) {throw new \InvalidArgumentException('Reminder must be 0–10080 minutes');}
  if ($minutes===null) {return ['reminder_minutes'=>null,'reminder_at'=>null];}
  $utc=new \DateTimeZone('UTC');
  $start=$event['all_day']?new \DateTimeImmutable($event['start_date'].' 09:00:00',$zone):new \DateTimeImmutable($event['start_at'],$utc);
  return ['reminder_minutes'=>$minutes,'reminder_at'=>$start->setTimezone($utc)->modify('-'.$minutes.' minutes')->format('Y-m-d H:i:s')];
 }
 private static function shift(\DateTimeImmutable $d,string $frequency,int $i): \DateTimeImmutable {
  if ($frequency==='daily'||$frequency==='weekly') {return $d->modify('+'.($i*($frequency==='weekly'?7:1)).' days');}
  $day=(int)$d->format('d');$target=$d->modify('first day of this month')->modify('+'.$i.' months');
  return $target->setDate((int)$target->format('Y'),(int)$target->format('m'),min($day,(int)$target->format('t')));
 }
 public static function occurrences(array $event,array $body,\DateTimeZone $zone): array {
  $frequency=$body['repeat']??'none';$count=$body['repeatCount']??1;
  if (!in_array($frequency,['none','daily','weekly','monthly'],true)||!is_int($count)||$count<1||$count>52||($frequency==='none'&&$count!==1)||($frequency!=='none'&&$count<2)) {throw new \InvalidArgumentException('Invalid recurrence: choose 2–52 occurrences');}
  $utc=new \DateTimeZone('UTC');$all=(bool)$event['all_day'];
  $start=$all?new \DateTimeImmutable($event['start_date'],$utc):(new \DateTimeImmutable($event['start_at'],$utc))->setTimezone($zone);
  $end=$all?new \DateTimeImmutable($event['end_date'],$utc):new \DateTimeImmutable($event['end_at'],$utc);
  $duration=$end->getTimestamp()-$start->getTimestamp();$result=[];
  for ($i=0;$i<$count;$i++) {
   $row=$event;
   if ($i>0) {
    $next=self::shift($start,$frequency,$i);
    if ($next->format('Y')>'2100') {throw new \InvalidArgumentException('Occurrence outside supported date range');}
    if (!$all&&$next->format('H:i:s')!==$start->format('H:i:s')) {throw new \InvalidArgumentException('Recurring time falls in a daylight-saving gap; choose another time');}
    $finish=$next->setTimestamp($next->getTimestamp()+$duration);
    if ($all) {$row['start_date']=$next->format('Y-m-d');$row['end_date']=$finish->format('Y-m-d');}
    else {$row['start_at']=$next->setTimezone($utc)->format('Y-m-d H:i:s');$row['end_at']=$finish->setTimezone($utc)->format('Y-m-d H:i:s');}
   }
   $result[]=$row+self::reminder($row,$body['reminderMinutes']??null,$zone);
  }return $result;
 }
}
