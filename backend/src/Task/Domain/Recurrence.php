<?php
declare(strict_types=1);
namespace App\Task\Domain;
final class Recurrence
{
 public static function settings(array $body): array {
  $r=$body['recurrence']??'none';$days=$body['reminderDays']??null;
  if (!in_array($r,['none','daily','weekly','monthly'],true)||($days!==null&&(!is_int($days)||$days<0||$days>30))) {throw new \InvalidArgumentException('Invalid automation settings');}
  return ['recurrence'=>$r,'reminder_days'=>$days];
 }
 public static function next(string $date,string $frequency): string {
  $d=new \DateTimeImmutable($date,new \DateTimeZone('UTC'));
  if ($frequency==='daily'||$frequency==='weekly') {return $d->modify($frequency==='daily'?'+1 day':'+7 days')->format('Y-m-d');}
  if ($frequency!=='monthly') {throw new \InvalidArgumentException('Invalid recurrence');}
  $next=$d->modify('first day of next month');
  return $next->setDate((int)$next->format('Y'),(int)$next->format('m'),min((int)$d->format('d'),(int)$next->format('t')))->format('Y-m-d');
 }
}
