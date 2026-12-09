<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Recruiter\InterviewStore;
use App\Calendar\Domain\EventRules;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\{Request,JsonResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/api/v1/admin/workspace/career/interviews')]
final readonly class InterviewController {
 public function __construct(private InterviewStore $store,private \App\Workspace\Infrastructure\WorkspaceStore $workspace){}
 private function json(array $data,int $status=200):JsonResponse{return new JsonResponse($data,$status,['Cache-Control'=>'no-store']);}
 private function handle(callable $fn):JsonResponse{try{return $fn();}catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return $this->json(['error'=>$e->getMessage()],422);}}
 private function body(Request $r):array{if(strlen($r->getContent())>100000)throw new \InvalidArgumentException('Request too large');return $r->toArray();}
 #[Route('',methods:['GET'])]
 public function list(Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->json($this->store->list($user->id,max(1,min(1000,$r->query->getInt('page',1))),$r->query->getString('status'))));}
 #[Route('',methods:['POST'])]
 public function create(Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->json($this->store->save($user->id,null,$this->body($r))??[],201));}
 #[Route('/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function update(string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(function()use($id,$r,$user){$v=$this->store->save($user->id,$id,$this->body($r));return $v===null?$this->json(['error'=>'Revision conflict or missing interview'],409):$this->json($v);});}
 #[Route('/{id}/schedule',requirements:['id'=>'[a-f0-9]{32}'],methods:['POST'])]
 public function schedule(string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(function()use($id,$r,$user){$event=$this->store->schedule($user->id,$id,$this->body($r),new \DateTimeZone($this->workspace->preferences($user->id)['preferences']['timezone']));return $event===null?$this->json(['error'=>'Revision conflict or missing interview'],409):$this->json($event,201);});}
 #[Route('/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['DELETE'])]
 public function delete(string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->store->delete($user->id,$id,EventRules::revision($this->body($r)['revision']??null))?$this->json(['status'=>'deleted']):$this->json(['error'=>'Revision conflict or missing interview'],409));}
}
