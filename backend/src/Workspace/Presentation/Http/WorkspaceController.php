<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Security\AdminUser;
use App\Workspace\Application\WorkspaceOverview;
use App\Workspace\Domain\Preferences;
use App\Workspace\Infrastructure\WorkspaceStore;
use App\Workspace\Infrastructure\SecurityAudit;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class WorkspaceController
{
 public function __construct(private WorkspaceOverview $overview,private WorkspaceStore $store,private SecurityAudit $audit) {}
 private function json(array $data,int $status=200): JsonResponse { return new JsonResponse($data,$status,['Cache-Control'=>'no-store']); }
 #[Route('/api/v1/admin/workspace',methods:['GET'])]
 public function overview(#[CurrentUser] AdminUser $user): JsonResponse { return $this->json($this->overview->read($user->id)); }
 #[Route('/api/v1/admin/workspace/preferences',methods:['PUT'])]
 public function preferences(Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  if (strlen($request->getContent())>8192) { return $this->json(['error'=>'Request too large'],413); }
  try {
   $body=$request->toArray();
   if (!is_int($body['revision']??null)||$body['revision']<0||!is_array($body['preferences']??null)) { throw new \InvalidArgumentException('Revision and preferences required'); }
   $saved=$this->store->save($user->id,$body['revision'],Preferences::validate($body['preferences']));
   if ($saved!==null) { $this->audit->record($user->id,'preferences.updated'); }
   return $saved===null?$this->json(['error'=>'Revision conflict'],409):$this->json($saved);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid preferences'],422); }
 }
 #[Route('/api/v1/admin/workspace/notifications',methods:['GET'])]
 public function notifications(#[CurrentUser] AdminUser $user): JsonResponse { return $this->json($this->store->notifications($user->id)); }
 #[Route('/api/v1/admin/workspace/notifications/test',methods:['POST'])]
 public function test(#[CurrentUser] AdminUser $user): JsonResponse
 {
  // Limit manual test notifications to avoid unlimited unread accumulation.
  if ($this->store->notifications($user->id)['unread']>=50) { return $this->json(['error'=>'Read existing notifications first'],429); }
  $id=$this->store->notify($user->id,'Workspace notification','Your private notification center is operational.');
  $this->audit->record($user->id,'notification.test');return $this->json(['id'=>$id],201);
 }
 #[Route('/api/v1/admin/workspace/notifications/{id}/read',requirements:['id'=>'[a-f0-9]{32}'],methods:['PATCH'])]
 public function read(string $id,#[CurrentUser] AdminUser $user): JsonResponse { if (!$this->store->read($user->id,$id)) { return $this->json(['error'=>'Not found'],404); } $this->audit->record($user->id,'notification.read');return $this->json(['status'=>'read']); }
 #[Route('/api/v1/admin/workspace/notifications/read-all',methods:['POST'])]
 public function readAll(#[CurrentUser] AdminUser $user): JsonResponse { $this->store->readAll($user->id);$this->audit->record($user->id,'notifications.read_all');return $this->json(['status'=>'read']); }
}
