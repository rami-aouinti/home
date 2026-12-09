<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Recruiter\NetworkStore;
use App\Calendar\Domain\EventRules;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\{Request,JsonResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/api/v1/admin/workspace/career/network')]
final readonly class NetworkController {
 public function __construct(private NetworkStore $store){}
 private function json(array $data,int $status=200):JsonResponse{return new JsonResponse($data,$status,['Cache-Control'=>'no-store']);}
 private function handle(callable $fn):JsonResponse{try{return $fn();}catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return $this->json(['error'=>$e->getMessage()],422);}}
 private function body(Request $r):array{if(strlen($r->getContent())>60000)throw new \InvalidArgumentException('Request too large');return $r->toArray();}
 private function page(Request $r):int{return max(1,min(1000,$r->query->getInt('page',1)));}
 #[Route('/{kind}',requirements:['kind'=>'companies|contacts'],methods:['GET'])]
 public function list(string $kind,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->json($this->store->list($user->id,$kind,$this->page($r),$r->query->getString('q'))));}
 #[Route('/{kind}',requirements:['kind'=>'companies|contacts'],methods:['POST'])]
 public function create(string $kind,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->json($this->store->save($user->id,$kind,null,$this->body($r))??[],201));}
 #[Route('/{kind}/{id}',requirements:['kind'=>'companies|contacts','id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function update(string $kind,string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(function()use($kind,$id,$r,$user){$v=$this->store->save($user->id,$kind,$id,$this->body($r));return $v===null?$this->json(['error'=>'Revision conflict or missing record'],409):$this->json($v);});}
 #[Route('/{kind}/{id}',requirements:['kind'=>'companies|contacts','id'=>'[a-f0-9]{32}'],methods:['DELETE'])]
 public function delete(string $kind,string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->store->delete($user->id,$kind,$id,EventRules::revision($this->body($r)['revision']??null))?$this->json(['status'=>'deleted']):$this->json(['error'=>'Revision conflict or missing record'],409));}
 #[Route('/contacts/{id}/history',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function history(string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->json($this->store->history($user->id,$id,$this->page($r))));}
 #[Route('/contacts/{id}/history',requirements:['id'=>'[a-f0-9]{32}'],methods:['POST'])]
 public function exchange(string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->json($this->store->exchange($user->id,$id,$this->body($r)),201));}
 #[Route('/contacts/{id}/history/{exchange}',requirements:['id'=>'[a-f0-9]{32}','exchange'=>'[a-f0-9]{32}'],methods:['DELETE'])]
 public function deleteExchange(string $id,string $exchange,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->store->deleteExchange($user->id,$id,$exchange)?$this->json(['status'=>'deleted']):$this->json(['error'=>'Not found'],404));}
}
