<?php
declare(strict_types=1);
namespace App\Controller;
use App\Security\AdminProvider;
use App\Security\AdminTokens;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
final readonly class AdminAuthController
{
 public function __construct(private AdminProvider $users, private AdminTokens $tokens, private UserPasswordHasherInterface $hasher, #[Autowire(service:'limiter.admin_login')] private RateLimiterFactory $limiter) {}
 private function response(array $data,int $status=200,array $headers=[]): JsonResponse
 {
  return new JsonResponse($data,$status,['Cache-Control'=>'no-store']+$headers);
 }
 #[Route('/api/v1/admin/login',methods:['POST'])]
 public function login(Request $request): JsonResponse
 {
  if (!$this->browserOriginAllowed($request)) return $this->response(['error'=>'Invalid origin'],403);
  if (!$this->limiter->create('global-admin-login')->consume()->isAccepted()) { return $this->response(['error'=>'Too many attempts'],429,['Retry-After'=>'60']); }
  if (strlen($request->getContent())>8192) { return $this->response(['error'=>'Request too large'],413); }
  try { $body=$request->toArray(); } catch (\Exception) { return $this->response(['error'=>'Invalid JSON'],400); }
  $email=$body['email']??null; $password=$body['password']??null;
  if (!is_string($email)||!is_string($password)||strlen($email)>254||strlen($password)>1024) { return $this->response(['error'=>'Invalid credentials'],401); }
  try { $user=$this->users->loadUserByIdentifier($email); } catch (UserNotFoundException) {
   password_verify($password,'$2y$12$BhzrFp0U5pQhVNyOfLhnlO1blpW.6AQoWQoGf6GyQIZT6z4Z1dyw2');
   return $this->response(['error'=>'Invalid credentials'],401);
  }
  if (!$this->hasher->isPasswordValid($user,$password)) { return $this->response(['error'=>'Invalid credentials'],401); }
  $remember=($body['remember']??false)===true;
  $browser=$request->headers->get('X-RA-Session')==='1';
  $ttl=$browser?($remember?604800:28800):AdminTokens::TTL;
  $token=$this->tokens->issue($user,$ttl);
  $response=$this->response(['accessToken'=>$token,'tokenType'=>'Bearer','expiresIn'=>$ttl]);
  if($browser){
   $previous=$request->cookies->get('__Secure-ra_session');
   if(is_string($previous))$this->tokens->revoke($previous);
   $response->headers->setCookie(Cookie::create('__Secure-ra_session',$token,$remember?time()+$ttl:0,'/api/v1/admin',null,true,true,false,Cookie::SAMESITE_STRICT));
  }
  return $response;
 }
 private function browserOriginAllowed(Request $request):bool
 {
  $origin=$request->headers->get('Origin');
  return ($origin===null||in_array($origin,['https://bro-world.tech','https://cv.bro-world.tech'],true))&&$request->headers->get('Sec-Fetch-Site')!=='cross-site';
 }
 #[Route('/api/v1/admin/session',methods:['POST'])]
 public function restore(Request $request):JsonResponse
 {
  if(!$this->browserOriginAllowed($request)||$request->headers->get('X-RA-Session')!=='1')return $this->response(['error'=>'Invalid origin'],403);
  $token=$request->cookies->get('__Secure-ra_session');
  $remaining=is_string($token)?$this->tokens->remaining($token):0;
  if($remaining<=0)return $this->response(['error'=>'Session expired'],401);
  return $this->response(['accessToken'=>$token,'tokenType'=>'Bearer','expiresIn'=>$remaining]);
 }
 #[Route('/api/v1/admin/me',methods:['GET'])]
 public function me(#[CurrentUser] AdminUser $user): JsonResponse
 {
  return $this->response(['email'=>$user->getUserIdentifier(),'roles'=>$user->getRoles()]);
 }
 #[Route('/api/v1/admin/logout',methods:['POST'])]
 public function logout(Request $request): JsonResponse
 {
  $header=$request->headers->get('Authorization','');
  if (preg_match('/^Bearer +([a-f0-9]{64})$/iD',$header,$m)) { $this->tokens->revoke($m[1]); }
  if($this->browserOriginAllowed($request)){
   $cookie=$request->cookies->get('__Secure-ra_session');
   if(is_string($cookie)&&isset($m[1])&&hash_equals($m[1],$cookie))$this->tokens->revoke($cookie);
  }
  $response=$this->response(['status'=>'logged_out']);
  $response->headers->clearCookie('__Secure-ra_session','/api/v1/admin',null,true,true,Cookie::SAMESITE_STRICT);
  return $response;
 }
}
