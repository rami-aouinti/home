<?php
declare(strict_types=1);
namespace App\Controller;
use App\Profile\ProfileEditor;
use App\Profile\ProfileValidator;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/api/v1/admin/profile/{locale}',requirements:['locale'=>'de|en'])]
final readonly class AdminProfileController
{
 public function __construct(private ProfileEditor $editor,private ProfileValidator $validator) {}
 private function response(array $body,int $status=200): JsonResponse { return new JsonResponse($body,$status,['Cache-Control'=>'no-store']); }
 #[Route('',methods:['GET'])]
 public function get(string $locale): JsonResponse
 {
  $draft=$this->editor->draft($locale);
  return $draft===null?$this->response(['error'=>'Profile not found'],404):$this->response($draft);
 }
 #[Route('',methods:['PUT'])]
 public function save(string $locale,Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  if (strlen($request->getContent())>32768) { return $this->response(['error'=>'Request too large'],413); }
  try { $body=$request->toArray(); } catch (\Exception) { return $this->response(['error'=>'Invalid JSON'],400); }
  $revision=$body['revision']??null; $profile=$body['profile']??null;
  if (!is_int($revision)||$revision<1||!is_array($profile)) { return $this->response(['error'=>'Revision and profile required'],422); }
  $errors=$this->validator->validate($profile);
  if ($errors!==[]) { return $this->response(['errors'=>$errors],422); }
  if (!$this->editor->save($locale,$revision,$this->validator->normalize($profile),$user->id)) { return $this->response(['error'=>'Revision conflict; reload draft'],409); }
  return $this->get($locale);
 }
 #[Route('/publish',methods:['POST'])]
 public function publish(string $locale,Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  if (strlen($request->getContent())>1024) { return $this->response(['error'=>'Request too large'],413); }
  try { $body=$request->toArray(); } catch (\Exception) { return $this->response(['error'=>'Invalid JSON'],400); }
  $revision=$body['revision']??null;
  if (!is_int($revision)||$revision<1) { return $this->response(['error'=>'Revision required'],422); }
  if (!$this->editor->publish($locale,$revision,$user->id)) { return $this->response(['error'=>'Revision conflict; reload draft'],409); }
  return $this->response(['status'=>'published','revision'=>$revision]);
 }
 #[Route('/history',methods:['GET'])]
 public function history(string $locale): JsonResponse { return $this->response(['items'=>$this->editor->history($locale)]); }
}
