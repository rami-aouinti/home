<?php
declare(strict_types=1);
namespace App\Workspace\Domain;
use App\Calendar\Domain\EventRules;
final class DocumentIntelligenceRules {
 public static function metadata(array $body,array $previous=[]):array{
  $raw=array_key_exists('tags',$body)?$body['tags']:($previous['tags']??'');
  if(!is_string($raw)||strlen($raw)>500||!preg_match('//u',$raw))throw new \InvalidArgumentException('Invalid tags');
  $tags=[];foreach(explode(',',$raw) as $part){$part=trim($part);if($part==='')continue;if(strlen($part)>50||preg_match('/[\x00-\x1f\x7f]/',$part))throw new \InvalidArgumentException('Invalid tag');$tags[mb_strtolower($part)]??=$part;}
  if(count($tags)>10)throw new \InvalidArgumentException('Maximum 10 tags');
  $expiry=array_key_exists('expires_on',$body)?$body['expires_on']:($previous['expires_on']??null);
  if($expiry===''||$expiry===null)$expiry=null;else $expiry=EventRules::date($expiry);
  $reminder=array_key_exists('reminder_days',$body)?$body['reminder_days']:($previous['reminder_days']??null);
  if(is_string($reminder)&&preg_match('/^\d{1,3}$/D',$reminder))$reminder=(int)$reminder;
  if($reminder!==null&&(!is_int($reminder)||!in_array($reminder,[0,7,14,30,60,90],true)))throw new \InvalidArgumentException('Invalid reminder lead time');
  if($expiry===null)$reminder=null;
  return ['tags'=>implode(', ',array_values($tags)),'expires_on'=>$expiry,'reminder_days'=>$reminder];
 }
}
