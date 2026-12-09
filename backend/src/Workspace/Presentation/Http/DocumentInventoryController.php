<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Workspace\Infrastructure\DocumentInventory;
use App\Calendar\Domain\EventRules;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\{Request,JsonResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/api/v1/admin/workspace/documents')]
final readonly class DocumentInventoryController {
 public function __construct(private DocumentInventory $store,private \App\Workspace\Infrastructure\VaultReadModel $vault,private \App\Workspace\Infrastructure\DocumentVersions $versions,private \App\Workspace\Infrastructure\VaultBinaryVersions $binary,private \App\Workspace\Infrastructure\WorkspaceStore $workspace){}
 private function json(array $data,int $status=200):JsonResponse{return new JsonResponse($data,$status,['Cache-Control'=>'no-store']);}
 private function handle(callable $fn):JsonResponse{try{return $fn();}catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return $this->json(['error'=>$e->getMessage()],422);}}
 private function today(int $owner):string{return (new \DateTimeImmutable('today',new \DateTimeZone($this->workspace->preferences($owner)['preferences']['timezone'])))->format('Y-m-d');}
 private function body(Request $r):array{if(strlen($r->getContent())>4096)throw new \InvalidArgumentException('Request too large');return $r->toArray();}
 #[Route('',methods:['GET'])]
 public function list(Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->json($this->store->list($user->id,max(1,min(1000,$r->query->getInt('page',1))),$r->query->getString('category'),$r->query->getString('q'),$r->query->getString('filter'),$this->today($user->id))));}
 #[Route('/summary',methods:['GET'])]
 public function summary(#[CurrentUser] AdminUser $user):JsonResponse{return $this->json($this->vault->summary($user->id,$this->today($user->id)));}
 #[Route('/{id}/attachments',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function attachments(string $id,#[CurrentUser] AdminUser $user):JsonResponse{$data=$this->vault->attachments($user->id,$id);return $data===null?$this->json(['error'=>'Not found'],404):$this->json($data);}
 #[Route('/{id}/file-history',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function fileHistory(string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{$data=$this->binary->history($user->id,$id,max(1,min(1000,$r->query->getInt('page',1))));return $data===null?$this->json(['error'=>'Not found'],404):$this->json($data);}
 #[Route('/{id}/attachments/{object}/select',requirements:['id'=>'[a-f0-9]{32}','object'=>'[a-f0-9]{32}'],methods:['POST'])]
 public function selectFile(string $id,string $object,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(function()use($id,$object,$r,$user){$revision=$this->body($r)['revision']??null;if(!is_int($revision)||$revision<0)throw new \InvalidArgumentException('Selection revision required');$data=$this->binary->select($user->id,$id,$object,$revision);return $data===null?$this->json(['error'=>'Revision conflict or missing document'],409):$this->json($data);});}
 #[Route('/{id}/versions',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function versions(string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{$data=$this->versions->list($user->id,$id,max(1,min(1000,$r->query->getInt('page',1))));return $data===null?$this->json(['error'=>'Not found'],404):$this->json($data);}
 #[Route('/{id}/versions/{version}/restore',requirements:['id'=>'[a-f0-9]{32}','version'=>'[1-9][0-9]{0,8}'],methods:['POST'])]
 public function restore(string $id,int $version,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(function()use($id,$version,$r,$user){$v=$this->versions->restore($user->id,$id,$version,EventRules::revision($this->body($r)['revision']??null));return $v===null?$this->json(['error'=>'Revision conflict or missing record'],409):$this->json($v);});}
 #[Route('',methods:['POST'])]
 public function create(Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->json($this->store->save($user->id,null,$this->body($r))??[],201));}
 #[Route('/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function update(string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(function()use($id,$r,$user){$v=$this->store->save($user->id,$id,$this->body($r));return $v===null?$this->json(['error'=>'Revision conflict or missing record'],409):$this->json($v);});}
 #[Route('/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['DELETE'])]
 public function delete(string $id,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->store->delete($user->id,$id,EventRules::revision($this->body($r)['revision']??null))?$this->json(['status'=>'deleted']):$this->json(['error'=>'Revision conflict or missing record'],409));}
}
