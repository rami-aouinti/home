<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Security\AdminUser;
use App\Workspace\Infrastructure\{VaultTransferGate,IsolatedVaultPipeline,VaultCrypto};
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\{Request,Response,JsonResponse,ResponseHeaderBag};
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\{CurrentUser,IsGranted};
#[IsGranted('ROLE_WORKSPACE')]
#[Route('/api/v1/admin/workspace/documents/{id}/attachments',requirements:['id'=>'[a-f0-9]{32}'])]
final readonly class VaultTransferController {
 public function __construct(private VaultTransferGate $gate,private IsolatedVaultPipeline $pipeline,
  #[Autowire(service:'limiter.vault_upload')] private RateLimiterFactory $uploadLimiter,
  #[Autowire(service:'limiter.vault_download')] private RateLimiterFactory $downloadLimiter){}
 private function headers():array{return ['Cache-Control'=>'private, no-store, max-age=0','X-Content-Type-Options'=>'nosniff','Referrer-Policy'=>'no-referrer','Cross-Origin-Resource-Policy'=>'same-origin'];}
 private function json(array $data,int $status):JsonResponse{return new JsonResponse($data,$status,$this->headers());}
 #[Route('',methods:['POST'])]
 public function upload(string $id,Request $request,#[CurrentUser] AdminUser $user):Response {
  if(!$this->gate->enabled())return $this->json(['error'=>'Transfers unavailable'],503);
  if(!$this->uploadLimiter->create((string)$user->id)->consume(1)->isAccepted())return $this->json(['error'=>'Rate limit exceeded'],429);
  $files=$request->files->all();$file=$files['file']??null;
  if(count($files)!==1||!$file instanceof UploadedFile||!$file->isValid())return $this->json(['error'=>'Exactly one valid file required'],422);
  $size=$file->getSize();
  if($size<1||$size>VaultCrypto::MAX_BYTES)return $this->json(['error'=>'Invalid file size'],413);
  $bytes=file_get_contents($file->getPathname(),false,null,0,VaultCrypto::MAX_BYTES+1);
  if($bytes===false||strlen($bytes)!==$size)return $this->json(['error'=>'Invalid file'],422);
  try{$object=$this->pipeline->ingest($user->id,$id,$bytes);return $this->json(['id'=>$object,'scanState'=>'quarantined'],201);}
  catch(\InvalidArgumentException){return $this->json(['error'=>'File or document unavailable'],422);}
  catch(\Throwable){return $this->json(['error'=>'Transfer unavailable'],503);}
 }
 #[Route('/{object}/download',requirements:['object'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function download(string $id,string $object,#[CurrentUser] AdminUser $user):Response {
  if(!$this->gate->enabled())return $this->json(['error'=>'Transfers unavailable'],503);
  if(!$this->downloadLimiter->create((string)$user->id)->consume(1)->isAccepted())return $this->json(['error'=>'Rate limit exceeded'],429);
  try{$file=$this->pipeline->readCleared($user->id,$id,$object);}
  catch(\InvalidArgumentException){return $this->json(['error'=>'File unavailable'],404);}
  catch(\Throwable){return $this->json(['error'=>'Transfer unavailable'],503);}
  $response=new Response($file['bytes'],200,$this->headers()+['Content-Type'=>'application/octet-stream','Content-Security-Policy'=>"default-src 'none'; sandbox",'Content-Length'=>(string)strlen($file['bytes'])]);
  $response->headers->set('Content-Disposition',$response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT,'document.'.$file['extension']));
  return $response;
 }
}
