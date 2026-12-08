<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Security\AdminUser;
use App\Security\AdminTokens;
use App\Workspace\Infrastructure\SecurityAudit;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class SecurityController
{
 public function __construct(private AdminTokens $tokens,private SecurityAudit $audit) {}
 private function json(array $data,int $status=200): JsonResponse { return new JsonResponse($data,$status,['Cache-Control'=>'no-store']); }
 private function token(Request $request): string
 {
  if (!preg_match('/^Bearer +([a-f0-9]{64})$/iD',$request->headers->get('Authorization',''),$m)) { throw new \LogicException('Authenticated bearer required'); }
  return $m[1];
 }
 #[Route('/api/v1/admin/workspace/security',methods:['GET'])]
 public function overview(Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  return $this->json(['sessions'=>$this->tokens->sessions($user->id,$this->token($request)),'audit'=>$this->audit->latest($user->id),'policy'=>['sessionTtlSeconds'=>AdminTokens::TTL,'workspaceRole'=>'ROLE_WORKSPACE','mfaEnabled'=>false]]);
 }
 #[Route('/api/v1/admin/workspace/security/sessions/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['DELETE'])]
 public function revoke(string $id,#[CurrentUser] AdminUser $user): JsonResponse { return $this->tokens->revokeSession($user->id,$id)?$this->json(['status'=>'revoked']):$this->json(['error'=>'Not found'],404); }
 #[Route('/api/v1/admin/workspace/security/sessions/revoke-others',methods:['POST'])]
 public function revokeOthers(Request $request,#[CurrentUser] AdminUser $user): JsonResponse { return $this->json(['revoked'=>$this->tokens->revokeOthers($user->id,$this->token($request))]); }
}
