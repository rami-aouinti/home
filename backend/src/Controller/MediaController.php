<?php
declare(strict_types=1);
namespace App\Controller;
use App\Media\MediaLibrary;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class MediaController
{
 public function __construct(private MediaLibrary $media) {}
 private function json(array $data,int $status=200): JsonResponse { return new JsonResponse($data,$status,['Cache-Control'=>'no-store']); }
 #[Route('/api/v1/admin/media',methods:['GET'])]
 public function index(Request $request): JsonResponse { $page=max(1,min(1000,$request->query->getInt('page',1))); return $this->json(['items'=>$this->media->list($page),'page'=>$page]); }
 #[Route('/api/v1/admin/media',methods:['POST'])]
 public function upload(Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  $file=$request->files->get('file');
  if (!$file instanceof UploadedFile) { return $this->json(['error'=>'File required'],422); }
  try { return $this->json($this->media->upload($file,$user->id),201); }
  catch (\InvalidArgumentException $e) { return $this->json(['error'=>$e->getMessage()],422); }
 }
 #[Route('/api/v1/admin/media/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function update(string $id,Request $request): JsonResponse
 {
  if (strlen($request->getContent())>4096) { return $this->json(['error'=>'Request too large'],413); }
  try { $body=$request->toArray(); } catch (\Exception) { return $this->json(['error'=>'Invalid JSON'],400); }
  try { $item=$this->media->update($id,$body); } catch (\InvalidArgumentException $e) { return $this->json(['error'=>$e->getMessage()],422); }
  return $item===null?$this->json(['error'=>'Not found'],404):$this->json($item);
 }
 private function serve(?array $file): Response
 {
  if ($file===null) { return $this->json(['error'=>'Not found'],404); }
  $response=new BinaryFileResponse($file['path'],200,['Content-Type'=>$file['mime'],'X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox",'Cache-Control'=>'private, no-store'],false);
  $response->setContentDisposition($file['mime']==='application/pdf'?ResponseHeaderBag::DISPOSITION_ATTACHMENT:ResponseHeaderBag::DISPOSITION_INLINE,$file['filename']);
  return $response;
 }
 #[Route('/api/v1/admin/media/{id}/file',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function privateFile(string $id): Response { return $this->serve($this->media->file($id)); }
 #[Route('/api/v1/admin/media/{id}/thumbnail',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function thumbnail(string $id): Response { return $this->serve($this->media->file($id,thumbnail:true)); }
 #[Route('/api/v1/media/{id}.{extension}',requirements:['id'=>'[a-f0-9]{32}','extension'=>'jpg|png|webp|pdf'],methods:['GET'])]
 public function publicFile(string $id,string $extension): Response { return $this->serve($this->media->file($id,true,$extension)); }
}
