<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Workspace\Infrastructure\DocumentCareerLinks;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\{Request,JsonResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/api/v1/admin/workspace/document-career')]
final readonly class DocumentCareerController {
 public function __construct(private DocumentCareerLinks $links){}
 private function json(array $data,int $status=200):JsonResponse{return new JsonResponse($data,$status,['Cache-Control'=>'no-store']);}
 private function handle(callable $fn):JsonResponse{try{return $fn();}catch(\InvalidArgumentException $e){return $this->json(['error'=>$e->getMessage()],422);}}
 #[Route('/targets/{kind}',requirements:['kind'=>'applications|interviews'],methods:['GET'])]
 public function targets(string $kind,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->json(['items'=>$this->links->targets($user->id,$kind,$r->query->getString('q'))]));}
 #[Route('/targets/{kind}/{target}/documents',requirements:['kind'=>'applications|interviews','target'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function documents(string $kind,string $target,#[CurrentUser] AdminUser $user):JsonResponse{$data=$this->links->documents($user->id,$kind,$target);return $data===null?$this->json(['error'=>'Not found'],404):$this->json(['items'=>$data]);}
 #[Route('/documents/{document}',requirements:['document'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function links(string $document,#[CurrentUser] AdminUser $user):JsonResponse{$data=$this->links->links($user->id,$document);return $data===null?$this->json(['error'=>'Not found'],404):$this->json($data);}
 #[Route('/documents/{document}/{kind}/{target}',requirements:['document'=>'[a-f0-9]{32}','kind'=>'applications|interviews','target'=>'[a-f0-9]{32}'],methods:['PUT','DELETE'])]
 public function change(string $document,string $kind,string $target,Request $r,#[CurrentUser] AdminUser $user):JsonResponse{return $this->handle(fn()=>$this->links->change($user->id,$document,$kind,$target,$r->isMethod('PUT'))?$this->json(['status'=>'ok']):$this->json(['error'=>'Not found'],404));}
}
