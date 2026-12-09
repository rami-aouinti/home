<?php
declare(strict_types=1);
namespace App\Controller;
use App\Recruiter\RecruiterStore;
use App\Security\AdminUser;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class RecruiterController
{
 public function __construct(private RecruiterStore $store,#[Autowire(service:'limiter.recruiter_contact')] private RateLimiterFactory $limiter,#[Autowire('%env(bool:PORTFOLIO_CONTACT_ENABLED)%')] private bool $contactEnabled,private \App\Workspace\Infrastructure\WorkspaceStore $workspace) {}
 private function json(array $data,int $status=200,array $headers=[]): JsonResponse { return new JsonResponse($data,$status,['Cache-Control'=>'no-store']+$headers); }
 private function body(Request $request): array
 {
  if (strlen($request->getContent())>24000) { throw new \InvalidArgumentException('Request too large'); }
  try { return $request->toArray(); } catch (\Exception) { throw new \InvalidArgumentException('Invalid JSON'); }
 }
 #[Route('/api/v1/contact/status',methods:['GET'])]
 public function contactAvailability(): JsonResponse { return $this->json(['enabled'=>$this->contactEnabled]); }
 #[Route('/api/v1/contact',methods:['POST'])]
 public function contact(Request $request): JsonResponse
 {
  if (!$this->contactEnabled) { return $this->json(['error'=>'Contact form unavailable'],503); }
  if (!$this->limiter->create('global-contact')->consume()->isAccepted()) { return $this->json(['error'=>'Too many requests'],429,['Retry-After'=>'60']); }
  try {
   $body=$this->body($request);
   if (($body['website']??'')!=='') { return $this->json(['status'=>'received'],202); }
   $this->store->contact($body); return $this->json(['status'=>'received'],202);
  } catch (\InvalidArgumentException $e) { return $this->json(['error'=>$e->getMessage()],422); }
 }
 #[Route('/api/v1/admin/recruiter/inbox',methods:['GET'])]
 public function inbox(Request $request): JsonResponse
 {
  try { return $this->json($this->store->inbox(max(1,min(1000,$request->query->getInt('page',1))),$request->query->getString('q'),$request->query->getString('status'))); }
  catch (\InvalidArgumentException $e) { return $this->json(['error'=>$e->getMessage()],422); }
 }
 #[Route('/api/v1/admin/recruiter/inbox/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function contactStatus(string $id,Request $request): JsonResponse
 {
  try { return $this->store->contactStatus($id,$this->body($request)['status']??null)?$this->json(['status'=>'updated']):$this->json(['error'=>'Not found'],404); }
  catch (\InvalidArgumentException $e) { return $this->json(['error'=>$e->getMessage()],422); }
 }
 #[Route('/api/v1/admin/recruiter/inbox/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['DELETE'])]
 public function deleteContact(string $id): JsonResponse { return $this->store->deleteContact($id)?$this->json(['status'=>'deleted']):$this->json(['error'=>'Not found'],404); }
 #[Route('/api/v1/admin/recruiter/opportunities',methods:['GET'])]
 public function opportunities(Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  try { return $this->json($this->store->opportunities(max(1,min(1000,$request->query->getInt('page',1))),$request->query->getString('q'),$request->query->getString('status'),$request->query->getString('priority'),$request->query->getString('workMode'),$request->query->getString('followUp'),(new \DateTimeImmutable('now',new \DateTimeZone($this->workspace->preferences($user->id)['preferences']['timezone'])))->format('Y-m-d'))); }
  catch (\InvalidArgumentException $e) { return $this->json(['error'=>$e->getMessage()],422); }
 }
 #[Route('/api/v1/admin/recruiter/opportunities',methods:['POST'])]
 public function create(Request $request,#[CurrentUser] AdminUser $user): JsonResponse { return $this->save(null,$request,$user); }
 #[Route('/api/v1/admin/recruiter/opportunities/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function update(string $id,Request $request,#[CurrentUser] AdminUser $user): JsonResponse { return $this->save($id,$request,$user); }
 private function save(?string $id,Request $request,AdminUser $user): JsonResponse
 {
  try { $item=$this->store->saveOpportunity($id,$this->body($request),$user->id); return $item===null?$this->json(['error'=>'Revision conflict'],409):$this->json($item,$id===null?201:200); }
  catch (\InvalidArgumentException $e) { return $this->json(['error'=>$e->getMessage()],422); }
 }
 #[Route('/api/v1/admin/recruiter/opportunities/{id}/stage',requirements:['id'=>'[a-f0-9]{32}'],methods:['PATCH'])]
 public function move(string $id,Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  try {
   $body=$this->body($request);
   if (!is_string($body['status']??null)||!is_int($body['revision']??null)) { throw new \InvalidArgumentException('Status and revision required'); }
   $item=$this->store->move($id,$body['status'],$body['revision'],$user->id);
   return $item===null?$this->json(['error'=>'Revision conflict or missing opportunity'],409):$this->json($item);
  } catch (\InvalidArgumentException $e) { return $this->json(['error'=>$e->getMessage()],422); }
 }
 #[Route('/api/v1/admin/recruiter/opportunities/{id}/history',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function history(string $id): JsonResponse { return $this->json(['items'=>$this->store->history($id)]); }
 #[Route('/api/v1/admin/recruiter/opportunities/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['DELETE'])]
 public function deleteOpportunity(string $id): JsonResponse { return $this->store->deleteOpportunity($id)?$this->json(['status'=>'deleted']):$this->json(['error'=>'Not found'],404); }
 #[Route('/api/v1/admin/recruiter/stats',methods:['GET'])]
 public function stats(): JsonResponse { return $this->json($this->store->stats()); }
}
