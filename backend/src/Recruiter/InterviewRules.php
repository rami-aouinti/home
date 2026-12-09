<?php
declare(strict_types=1);
namespace App\Recruiter;
use App\Calendar\Domain\EventRules;
final class InterviewRules {
 public const KINDS=['screening','technical','hr','onsite','final','other'];
 public const STATUSES=['planned','completed','cancelled'];
 public static function validate(array $body):array {
  $data=[];
  foreach(['title'=>200,'preparation'=>8000,'questions'=>8000,'outcome'=>8000,'next_steps'=>8000] as $key=>$max){
   $v=$body[$key]??($key==='title'?null:'');
   if(!is_string($v)||strlen($v)>$max||!preg_match('//u',$v)||($key==='title'&&trim($v)===''))throw new \InvalidArgumentException('Invalid '.$key);
   $data[$key]=trim($v);
  }
  foreach(['kind'=>self::KINDS,'status'=>self::STATUSES] as $key=>$allowed){$v=$body[$key]??null;if(!in_array($v,$allowed,true))throw new \InvalidArgumentException('Invalid '.$key);$data[$key]=$v;}
  $date=$body['interview_date']??null;$data['interview_date']=$date===null||$date===''?null:EventRules::date($date);
  $id=$body['opportunity_id']??null;if($id!==null&&(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)))throw new \InvalidArgumentException('Invalid application');
  $data['opportunity_id']=$id;
  $rating=$body['rating']??null;if($rating!==null&&(!is_int($rating)||$rating<1||$rating>5))throw new \InvalidArgumentException('Rating must be 1–5');
  $data['rating']=$rating;return $data;
 }
}
