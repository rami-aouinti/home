<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
final readonly class GoogleAnalyticsReport
{
 public function __construct(private CacheInterface $cache) {}
 public function read(int $days): array
 {
  $property=getenv('HOME_GA4_PROPERTY_ID')?:'568322981';
  $path='/run/home-google/analytics.json';
  if(getenv('HOME_GA4_ENABLED')!=='1'||!is_readable($path)){return ['status'=>'not_configured','propertyId'=>$property];}
  if(!preg_match('/^[0-9]{1,20}$/D',$property)){throw new \RuntimeException('Invalid property');}
  return $this->cache->get('home.ga4.v1.'.$property.'.'.$days, function(ItemInterface $item)use($property,$path,$days):array{
   $item->expiresAfter(900);
   $credentials=json_decode((string)file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
   $email=$credentials['client_email']??null;$key=$credentials['private_key']??null;
   if(($credentials['type']??null)!=='service_account'||!is_string($email)||!is_string($key)){throw new \RuntimeException('Invalid credentials');}
   $now=time();$encode=static fn(string $s):string=>rtrim(strtr(base64_encode($s),'+/','-_'),'=');
   $jwt=$encode('{"alg":"RS256","typ":"JWT"}').'.'.$encode(json_encode(['iss'=>$email,'scope'=>'https://www.googleapis.com/auth/analytics.readonly','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3600],JSON_THROW_ON_ERROR));
   if(!openssl_sign($jwt,$signature,$key,OPENSSL_ALGO_SHA256)){throw new \RuntimeException('Signing failed');}
   $auth=$this->post('https://oauth2.googleapis.com/token',http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$jwt.'.'.$encode($signature)]),'application/x-www-form-urlencoded');
   $token=$auth['access_token']??null;if(!is_string($token)||!preg_match('/^[A-Za-z0-9._~+\/-]+={0,2}$/D',$token)){throw new \RuntimeException('Invalid token');}
   $range=[['startDate'=>$days.'daysAgo','endDate'=>'yesterday']];
   $report=fn(array $query):array=>$this->post('https://analyticsdata.googleapis.com/v1beta/properties/'.$property.':runReport',json_encode(['dateRanges'=>$range]+$query,JSON_THROW_ON_ERROR),'application/json',$token);
   $metrics=static fn(array $names):array=>array_map(static fn(string $n):array=>['name'=>$n],$names);
   $names=['activeUsers','sessions','screenPageViews','engagementRate'];
   $totals=$report(['metrics'=>$metrics($names)]);
   $values=$totals['rows'][0]['metricValues']??[];
   $summary=[];foreach($names as $i=>$name){$summary[$name]=(float)($values[$i]['value']??0);}
   $series=$report(['dimensions'=>[['name'=>'date']],'metrics'=>$metrics(['activeUsers','sessions','screenPageViews']),'orderBys'=>[['dimension'=>['dimensionName'=>'date']]],'limit'=>90]);
   $events=$report(['dimensions'=>[['name'=>'eventName']],'metrics'=>$metrics(['eventCount']),'dimensionFilter'=>['filter'=>['fieldName'=>'eventName','inListFilter'=>['values'=>['cv_download','contact_success','github_click','cv_print','share_linkedin','share_whatsapp','project_view']]]],'limit'=>20]);
   $rows=static function(array $result):array{return array_map(static fn(array $r):array=>['label'=>(string)($r['dimensionValues'][0]['value']??''),'values'=>array_map(static fn(array $v):float=>(float)($v['value']??0),$r['metricValues']??[])],$result['rows']??[]);};
   return ['status'=>'connected','propertyId'=>$property,'days'=>$days,'fetchedAt'=>gmdate(DATE_ATOM),'summary'=>$summary,'daily'=>$rows($series),'events'=>$rows($events)];
  });
 }
 private function post(string $url,string $body,string $type,?string $token=null):array
 {
  $headers="Content-Type: ".$type."\r\nAccept: application/json\r\n".($token===null?'':"Authorization: Bearer ".$token."\r\n");
  $context=stream_context_create(['http'=>['method'=>'POST','header'=>$headers,'content'=>$body,'timeout'=>8,'follow_location'=>0,'ignore_errors'=>true]]);
  $raw=@file_get_contents($url,false,$context,0,2097152);
  if($raw===false||!preg_match('/^HTTP\/\S+ 2\d\d\b/',$http_response_header[0]??'')){throw new \RuntimeException('Google reporting request failed');}
  $data=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($data)){throw new \RuntimeException('Invalid Google response');}return $data;
 }
}
