<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
final readonly class GoogleSearchReport
{
 public function __construct(private CacheInterface $cache) {}
 public function read(int $days): array
 {
  $site=getenv('HOME_GSC_SITE')?:'https://bro-world.tech/';
  $path='/run/home-google/analytics.json';
  if(getenv('HOME_GSC_ENABLED')!=='1'||!is_readable($path)){return ['status'=>'not_configured','site'=>$site];}
  if(!in_array($site,['https://bro-world.tech/','sc-domain:bro-world.tech'],true)||!in_array($days,[7,30,90],true)){throw new \InvalidArgumentException('Invalid reporting configuration');}
  return $this->cache->get('home.gsc.v1.'.hash('sha256',$site).'.'.$days,function(ItemInterface $item)use($site,$path,$days):array{
   $item->expiresAfter(900);
   $credentials=json_decode((string)file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
   $email=$credentials['client_email']??null;$key=$credentials['private_key']??null;
   if(($credentials['type']??null)!=='service_account'||!is_string($email)||!is_string($key)){throw new \RuntimeException('Invalid credentials');}
   $now=time();$encode=static fn(string $s):string=>rtrim(strtr(base64_encode($s),'+/','-_'),'=');
   $jwt=$encode('{"alg":"RS256","typ":"JWT"}').'.'.$encode(json_encode(['iss'=>$email,'scope'=>'https://www.googleapis.com/auth/webmasters.readonly','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3600],JSON_THROW_ON_ERROR));
   if(!openssl_sign($jwt,$signature,$key,OPENSSL_ALGO_SHA256)){throw new \RuntimeException('Signing failed');}
   $auth=$this->post('https://oauth2.googleapis.com/token',http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$jwt.'.'.$encode($signature)]),'application/x-www-form-urlencoded');
   $token=$auth['access_token']??null;if(!is_string($token)||!preg_match('/^[A-Za-z0-9._~+\/-]+={0,2}$/D',$token)){throw new \RuntimeException('Invalid token');}

   $end=new \DateTimeImmutable('today',new \DateTimeZone('America/Los_Angeles'));
   $end=$end->modify('-3 days');$start=$end->modify('-'.($days-1).' days');
   $range=['startDate'=>$start->format('Y-m-d'),'endDate'=>$end->format('Y-m-d'),'type'=>'web','dataState'=>'final'];
   $url='https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/searchAnalytics/query';
   $query=fn(array $extra):array=>$this->post($url,json_encode($range+$extra,JSON_THROW_ON_ERROR),'application/json',$token);
   $normalize=static fn(array $r):array=>['label'=>(string)($r['keys'][0]??''),'clicks'=>(int)($r['clicks']??0),'impressions'=>(int)($r['impressions']??0),'ctr'=>(float)($r['ctr']??0),'position'=>isset($r['position'])?(float)$r['position']:null];
   $total=$query([]);
   $result=['status'=>'connected','site'=>$site,'startDate'=>$range['startDate'],'endDate'=>$range['endDate'],'fetchedAt'=>gmdate(DATE_ATOM),'summary'=>$normalize($total['rows'][0]??[])];
   foreach(['date'=>'daily','query'=>'queries','page'=>'pages','country'=>'countries','device'=>'devices'] as $dimension=>$name){
    $rows=$query(['dimensions'=>[$dimension],'rowLimit'=>$dimension==='date'?90:25]);
    $result[$name]=array_map($normalize,$rows['rows']??[]);
   }
   usort($result['daily'],static fn(array $a,array $b):int=>strcmp($a['label'],$b['label']));
   return $result;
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
