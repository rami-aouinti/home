<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Security\AdminUser;
use App\Workspace\Domain\SeoAuditReport;
use App\Workspace\Infrastructure\SeoAuditStore;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class SeoAuditController
{
 public function __construct(private SeoAuditStore $store) {}
 private function json(array $data,int $status=200):JsonResponse {return new JsonResponse($data,$status,['Cache-Control'=>'no-store']);}
 #[Route('/api/v1/admin/workspace/seo/audits',methods:['GET'])]
 public function list(#[CurrentUser] AdminUser $user):JsonResponse {return $this->json(['items'=>$this->store->list($user->id)]);}
 #[Route('/api/v1/admin/workspace/seo/audits',methods:['POST'])]
 public function create(Request $request,#[CurrentUser] AdminUser $user):JsonResponse
 {
  if(strlen($request->getContent())>32768){return $this->json(['error'=>'Request too large'],413);}
  try{$checks=SeoAuditReport::validate($request->toArray());}
  catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException){return $this->json(['error'=>'Invalid audit report'],422);}
  $items=$this->store->save($user->id,$checks);
  return $items===null?$this->json(['error'=>'Too many audits; try again later'],429):$this->json(['items'=>$items],201);
 }
}
