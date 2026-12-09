<?php
declare(strict_types=1);
namespace App\Calendar\Google;
final class GoogleCalendarClient
{
 private const BASE='https://www.googleapis.com/calendar/v3/';
 private function get(string $token,string $path,array $query): array {
  if (!preg_match('/^[A-Za-z0-9._~+\/=-]+$/D',$token)) {throw new \RuntimeException('Invalid provider token');}
  $ctx=stream_context_create(['http'=>['method'=>'GET','header'=>"Authorization: Bearer ".$token."\r\nAccept: application/json\r\nConnection: close",'timeout'=>10,'ignore_errors'=>true,'follow_location'=>0,'max_redirects'=>0],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
  $body=@file_get_contents(self::BASE.$path.'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986),false,$ctx,0,2097153);
  if ($body===false||strlen($body)>2097152||!preg_match('/^HTTP\/\S+ 200\b/',$http_response_header[0]??'')) {throw new \RuntimeException('Google Calendar request failed');}
  $data=json_decode($body,true,32,JSON_THROW_ON_ERROR);
  if (!is_array($data)||!is_array($data['items']??[])) {throw new \RuntimeException('Invalid Google Calendar response');}return $data;
 }
 private function pages(string $token,string $path,array $query,int $limit): array {
  $items=[];$seen=[];
  for ($i=0;$i<5;$i++) {
   $data=$this->get($token,$path,$query);
   foreach ($data['items']??[] as $item) {if (!is_array($item)) {throw new \RuntimeException('Invalid Google item');}$items[]=$item;if(count($items)>$limit){throw new \RuntimeException('Google result exceeds import limit');}}
   $next=$data['nextPageToken']??null;
   if ($next===null||$next==='') {return $items;}
   if (!is_string($next)||strlen($next)>4096||isset($seen[$next])) {throw new \RuntimeException('Invalid Google pagination');}
   $seen[$next]=true;$query['pageToken']=$next;
  }throw new \RuntimeException('Google pagination limit exceeded; shorten import range');
 }
 public function calendars(string $token): array {
  $rows=$this->pages($token,'users/me/calendarList',['maxResults'=>100,'minAccessRole'=>'reader','showHidden'=>'false','fields'=>'nextPageToken,items(id,summary,summaryOverride,timeZone,primary,accessRole)'],500);
  return array_values(array_filter($rows,static fn(array $x):bool=>is_string($x['id']??null)&&strlen($x['id'])<=1024));
 }
 public function events(string $token,string $calendar,\DateTimeImmutable $from,\DateTimeImmutable $until): array {
  return $this->pages($token,'calendars/'.rawurlencode($calendar).'/events',['maxResults'=>250,'singleEvents'=>'true','showDeleted'=>'false','timeMin'=>$from->format(DATE_ATOM),'timeMax'=>$until->format(DATE_ATOM),'fields'=>'nextPageToken,items(id,status,summary,start,end,updated)'],1000);
 }
}
