<?php
declare(strict_types=1);
namespace App\Calendar\Presentation\Http;
use App\Calendar\Google\ConnectionStore;
use App\Calendar\Google\GoogleConfig;
use App\Calendar\Google\GoogleAuthorization;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/api/v1/admin/workspace/calendar/google')]
final readonly class GoogleStatusController
{
 public function __construct(private GoogleConfig $config,private ConnectionStore $connections,private GoogleAuthorization $authorization,private \App\Calendar\Google\GoogleCalendarImport $import,private \App\Calendar\Google\GoogleSyncStore $sync,private \App\Calendar\Google\GoogleSyncRunner $runner) {}
 private function json(array $data,int $status=200): JsonResponse {return new JsonResponse($data,$status,['Cache-Control'=>'no-store','Referrer-Policy'=>'no-referrer']);}
 private function session(Request $r): string {
  if (!preg_match('/^Bearer +([a-f0-9]{64})$/iD',$r->headers->get('Authorization',''),$m)) {throw new \InvalidArgumentException('Invalid session');}
  return hash('sha256',$m[1]);
 }
 private function handle(callable $fn,bool $enabled=true): JsonResponse {
  if ($enabled&&!$this->config->enabled()) {return $this->json(['error'=>'Google Calendar disabled'],503);}
  try {return $this->json($fn());}
  catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException) {return $this->json(['error'=>'Invalid Google authorization request; restart connection'],422);}
  catch (\Throwable) {return $this->json(['error'=>'Google authorization operation failed'],502);}
 }
 #[Route('/status',methods:['GET'])]
 public function status(#[CurrentUser] AdminUser $user): JsonResponse {
  return $this->json(['enabled'=>$this->config->enabled(),'authorizationAvailable'=>$this->config->enabled(),'mode'=>'read-only']+$this->connections->status($user->id));
 }
 #[Route('/authorize',methods:['POST'])]
 public function authorize(Request $r,#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(fn()=>$this->authorization->begin($user->id,$this->session($r)));}
 #[Route('/complete',methods:['POST'])]
 public function complete(Request $r,#[CurrentUser] AdminUser $user): JsonResponse {
  return $this->handle(function()use($r,$user):array {
   if (strlen($r->getContent())>8192) {throw new \InvalidArgumentException('Request too large');}
   $b=$r->toArray();
   if (!is_string($b['state']??null)||!is_string($b['code']??null)) {throw new \InvalidArgumentException('Invalid callback');}
   $this->authorization->complete($user->id,$this->session($r),$b['state'],$b['code']);
   return $this->connections->status($user->id);
  });
 }
 #[Route('/calendars',methods:['GET'])]
 public function calendars(#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(fn()=>['items'=>$this->import->calendars($user->id)]);}
 #[Route('/import',methods:['POST'])]
 public function import(Request $r,#[CurrentUser] AdminUser $user): JsonResponse {
  return $this->handle(function()use($r,$user):array {
   if(strlen($r->getContent())>4096){throw new \InvalidArgumentException('Request too large');}
   $b=$r->toArray();foreach(['calendarId','from','until'] as $k){if(!is_string($b[$k]??null)){throw new \InvalidArgumentException('Invalid import request');}}
   return $this->import->import($user->id,$b['calendarId'],$b['from'],$b['until']);
  });
 }
 #[Route('/sources',methods:['GET'])]
 public function sources(#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(fn()=>['items'=>$this->sync->sources($user->id)],false);}
 #[Route('/sources',methods:['POST'])]
 public function select(Request $r,#[CurrentUser] AdminUser $user): JsonResponse {
  return $this->handle(function()use($r,$user):array {
   if(strlen($r->getContent())>4096){throw new \InvalidArgumentException('Request too large');}
   $b=$r->toArray();if(!is_string($b['calendarId']??null)){throw new \InvalidArgumentException('Calendar required');}
   return ['items'=>$this->runner->select($user->id,$b['calendarId'])];
  });
 }
 #[Route('/sources/{id}',requirements:['id'=>'[a-f0-9]{64}'],methods:['DELETE'])]
 public function removeSource(string $id,#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(function()use($id,$user):array {$this->sync->remove($user->id,$id);return ['status'=>'removed'];},false);}
 #[Route('/sources/{id}/sync',requirements:['id'=>'[a-f0-9]{64}'],methods:['POST'])]
 public function syncNow(string $id,#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(fn()=>$this->runner->runOne($user->id,$id,true));}
 #[Route('/history',methods:['GET'])]
 public function history(#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(fn()=>['items'=>$this->sync->history($user->id)],false);}
 #[Route('/connection',methods:['DELETE'])]
 public function disconnect(#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(fn()=>$this->authorization->disconnect($user->id),false);}
}
