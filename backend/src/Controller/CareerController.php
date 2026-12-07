<?php
declare(strict_types=1);
namespace App\Controller;
use App\Career\CareerStore;
use App\Career\CareerValidator;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class CareerController
{
 public function __construct(private CareerStore $store,private CareerValidator $validator) {}
 private function response(array $body,int $status=200): JsonResponse { return new JsonResponse($body,$status,['Cache-Control'=>'no-store']); }
 #[Route('/api/v1/career/{locale}',requirements:['locale'=>'de|en'],methods:['GET'])]
 public function publicCareer(string $locale): JsonResponse
 {
  $data=$this->store->read($locale);
  return $data===null?$this->response(['error'=>'Not found'],404):new JsonResponse($data,200,['Cache-Control'=>'public, max-age=60']);
 }
 #[Route('/api/v1/admin/career/{locale}',requirements:['locale'=>'de|en'],methods:['GET'])]
 public function draft(string $locale): JsonResponse
 {
  $data=$this->store->read($locale,true);
  return $data===null?$this->response(['error'=>'Not found'],404):$this->response($data);
 }
 #[Route('/api/v1/admin/career/{locale}',requirements:['locale'=>'de|en'],methods:['PUT'])]
 public function save(string $locale,Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  if (strlen($request->getContent())>262144) { return $this->response(['error'=>'Request too large'],413); }
  try { $body=$request->toArray(); } catch (\Exception) { return $this->response(['error'=>'Invalid JSON'],400); }
  if (!is_int($body['revision']??null)||$body['revision']<1||!is_array($body['career']??null)) { return $this->response(['error'=>'Revision and career required'],422); }
  try { $career=$this->validator->normalize($body['career']); } catch (\InvalidArgumentException $e) { return $this->response(['error'=>$e->getMessage()],422); }
  if (!$this->store->save($locale,$body['revision'],$career,$user->id)) { return $this->response(['error'=>'Revision conflict'],409); }
  return $this->draft($locale);
 }
 #[Route('/api/v1/admin/career/{locale}/publish',requirements:['locale'=>'de|en'],methods:['POST'])]
 public function publish(string $locale,Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  if (strlen($request->getContent())>1024) { return $this->response(['error'=>'Request too large'],413); }
  try { $body=$request->toArray(); } catch (\Exception) { return $this->response(['error'=>'Invalid JSON'],400); }
  if (!is_int($body['revision']??null)||$body['revision']<1) { return $this->response(['error'=>'Revision required'],422); }
  if (!$this->store->publish($locale,$body['revision'],$user->id)) { return $this->response(['error'=>'Revision conflict'],409); }
  return $this->response(['status'=>'published','revision'=>$body['revision']]);
 }
 #[Route('/api/v1/admin/career/{locale}/history',requirements:['locale'=>'de|en'],methods:['GET'])]
 public function history(string $locale): JsonResponse { return $this->response(['items'=>$this->store->history($locale)]); }
}
