<?php
declare(strict_types=1);
namespace App\Recruiter;
final class ApplicationMetadata {
 public static function validate(array $body,array $previous=[]): array {
  $data=[];
  foreach(['job_url'=>1000,'location'=>200,'technologies'=>500] as $key=>$max){
   $v=array_key_exists($key,$body)?$body[$key]:($previous[$key]??null);
   if($v===null||$v===''){$data[$key]=null;continue;}
   if(!is_string($v)||strlen($v)>$max||!preg_match('//u',$v))throw new \InvalidArgumentException('Invalid '.$key);
   $data[$key]=trim($v)?:null;
  }
  if($data['job_url']!==null&&(!filter_var($data['job_url'],FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($data['job_url'],PHP_URL_SCHEME)),['http','https'],true)||parse_url($data['job_url'],PHP_URL_USER)!==null))throw new \InvalidArgumentException('Invalid job URL');
  foreach(['work_mode'=>['onsite','hybrid','remote'],'priority'=>['low','normal','high','urgent']] as $key=>$allowed){
   $v=array_key_exists($key,$body)?$body[$key]:($previous[$key]??($key==='priority'?'normal':null));
   if($key==='work_mode'&&($v===null||$v==='')){$data[$key]=null;continue;}
   if(!in_array($v,$allowed,true))throw new \InvalidArgumentException('Invalid '.$key);
   $data[$key]=$v;
  }
  foreach(['salary_min','salary_max'] as $key){
   $v=array_key_exists($key,$body)?$body[$key]:($previous[$key]??null);
   if($v===null||$v===''){$data[$key]=null;continue;}
   if(!is_int($v)&&!(is_string($v)&&preg_match('/^[0-9]{1,7}$/D',$v)))throw new \InvalidArgumentException('Invalid salary');
   $v=(int)$v;if($v<0||$v>1000000)throw new \InvalidArgumentException('Invalid salary');$data[$key]=$v;
  }
  if($data['salary_min']!==null&&$data['salary_max']!==null&&$data['salary_min']>$data['salary_max'])throw new \InvalidArgumentException('Salary minimum exceeds maximum');
  foreach(['applied_date','follow_up_date'] as $key){
   $v=array_key_exists($key,$body)?$body[$key]:($previous[$key]??null);
   $data[$key]=$v===null||$v===''?null:\App\Calendar\Domain\EventRules::date($v);
  }
  return $data;
 }
}
