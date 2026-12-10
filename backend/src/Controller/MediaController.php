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
 public function index(Request $request): JsonResponse { $page=max(1,min(1000,$request->query->getInt('page',1))); $folder=$request->query->get('folder'); return $this->json(['items'=>$this->media->list($page,$folder==='root'?null:$folder,$folder!==null,$request->query->get('view')==='trash',mb_substr(trim($request->query->getString('q')),0,150),$request->query->getString('sort','recent'),$request->query->getString('filter','all'),$request->query->getBoolean('favorites'),$request->query->getBoolean('duplicates'),$request->query->get('label'),$request->query->getBoolean('publishedOnly'),$request->query->getBoolean('recentOnly')),'page'=>$page]); }
 #[Route('/api/v1/admin/media',methods:['POST'])]
 public function upload(Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  $file=$request->files->get('file');
  if (!$file instanceof UploadedFile) { return $this->json(['error'=>'File required'],422); }
  try {
   $source=$request->request->get('sourceAssetId')?:null;
   $raw=$request->request->get('transformation');
   $transformation=null;
   if ($raw!==null) {
    if (!is_string($raw)||strlen($raw)>4096||$source===null) { throw new \InvalidArgumentException('Invalid transformation'); }
    $transformation=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
    if (!is_array($transformation)) { throw new \InvalidArgumentException('Invalid transformation'); }
   }
   return $this->json($this->media->upload($file,$user->id,$request->request->get('folderId')?:null,$source,$transformation),201);
  } catch (\JsonException $e) { return $this->json(['error'=>'Invalid transformation JSON'],422); }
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

 #[Route('/api/v1/admin/media/folders',methods:['GET'])]
 public function folders(): JsonResponse { return $this->json(['items'=>$this->media->folders()]); }
 #[Route('/api/v1/admin/media/folders',methods:['POST'])]
 public function createFolder(Request $request): JsonResponse
 {
  try {
   $body=$request->toArray();
   if (!is_string($body['name']??null)||(!is_null($body['parentId']??null)&&!is_string($body['parentId']))) { throw new \InvalidArgumentException('Invalid folder data'); }
   return $this->json($this->media->createFolder($body['name'],$body['parentId']??null),201);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid folder data or parent'],422); }
 }
 #[Route('/api/v1/admin/media/{id}/move',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function move(string $id,Request $request): JsonResponse
 {
  try {
   $body=$request->toArray();
   if (!array_key_exists('folderId',$body)||($body['folderId']!==null&&!is_string($body['folderId']))) { throw new \InvalidArgumentException('Invalid destination'); }
   $item=$this->media->moveAsset($id,$body['folderId']);
   return $item===null?$this->json(['error'=>'Not found'],404):$this->json($item);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid destination'],422); }
 }

 #[Route('/api/v1/admin/media/folders/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function editFolder(string $id,Request $request): JsonResponse
 {
  try {
   $body=$request->toArray();
   if (!is_string($body['name']??null)||!array_key_exists('parentId',$body)||($body['parentId']!==null&&!is_string($body['parentId']))) { throw new \InvalidArgumentException('Invalid folder data'); }
   return $this->json($this->media->editFolder($id,$body['name'],$body['parentId']));
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid folder name or hierarchy'],422); }
 }
 #[Route('/api/v1/admin/media/{id}/rename',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function rename(string $id,Request $request): JsonResponse
 {
  try {
   $body=$request->toArray();
   if (!is_string($body['name']??null)) { throw new \InvalidArgumentException('Invalid name'); }
   $item=$this->media->renameAsset($id,$body['name']);
   return $item===null?$this->json(['error'=>'Not found'],404):$this->json($item);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid filename; keep the original extension'],422); }
 }
 #[Route('/api/v1/admin/media/batch/move',methods:['PUT'])]
 public function batchMove(Request $request): JsonResponse
 {
  if (strlen($request->getContent())>8192) { return $this->json(['error'=>'Request too large'],413); }
  try {
   $body=$request->toArray();
   if (!is_array($body['ids']??null)||!array_key_exists('folderId',$body)||($body['folderId']!==null&&!is_string($body['folderId']))) { throw new \InvalidArgumentException('Invalid selection'); }
   return $this->json(['moved'=>$this->media->moveAssets($body['ids'],$body['folderId'])]);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid selection or destination'],422); }
 }

 #[Route('/api/v1/admin/media/batch/trash',methods:['PUT'])]
 public function trash(Request $request): JsonResponse { return $this->trashAction($request,false); }
 #[Route('/api/v1/admin/media/batch/restore',methods:['PUT'])]
 public function restore(Request $request): JsonResponse { return $this->trashAction($request,true); }
 private function trashAction(Request $request,bool $restore): JsonResponse
 {
  if (strlen($request->getContent())>8192) { return $this->json(['error'=>'Request too large'],413); }
  try {
   $body=$request->toArray();
   if (!is_array($body['ids']??null)) { throw new \InvalidArgumentException('Invalid selection'); }
   return $this->json(['affected'=>$this->media->trashAssets($body['ids'],$restore)]);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid selection; published files cannot be trashed'],422); }
 }

 #[Route('/api/v1/admin/media/batch/copy',methods:['POST'])]
 public function copyAssets(Request $request,#[CurrentUser] AdminUser $user): JsonResponse
 {
  if (strlen($request->getContent())>8192) { return $this->json(['error'=>'Request too large'],413); }
  try {
   $body=$request->toArray();
   if (!is_array($body['ids']??null)||!array_key_exists('folderId',$body)||($body['folderId']!==null&&!is_string($body['folderId']))) { throw new \InvalidArgumentException('Invalid selection'); }
   return $this->json(['copied'=>$this->media->copyAssets($body['ids'],$body['folderId'],$user->id)],201);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid selection or destination; maximum 10 files'],422); }
 }

 #[Route('/api/v1/admin/media/{id}/versions',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function versions(string $id,Request $request): JsonResponse
 {
  $result=$this->media->versions($id,max(1,min(1000,$request->query->getInt('page',1))));
  return $result===null?$this->json(['error'=>'Not found'],404):$this->json($result);
 }

 #[Route('/api/v1/admin/media/statistics',methods:['GET'])]
 public function statistics(): JsonResponse { return $this->json($this->media->statistics()); }
 #[Route('/api/v1/admin/media/{id}/favorite',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function favorite(string $id,Request $request): JsonResponse
 {
  try {
   $body=$request->toArray();
   if (!is_bool($body['favorite']??null)) { throw new \InvalidArgumentException('Boolean favorite required'); }
   $item=$this->media->favorite($id,$body['favorite']);
   return $item===null?$this->json(['error'=>'Not found'],404):$this->json($item);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid favorite flag'],422); }
 }

 #[Route('/api/v1/admin/media/labels',methods:['GET'])]
 public function labels(): JsonResponse { return $this->json(['items'=>$this->media->labels()]); }
 #[Route('/api/v1/admin/media/labels',methods:['POST'])]
 public function createLabel(Request $request): JsonResponse
 {
  try {
   $body=$request->toArray();
   if (!is_string($body['name']??null)||!is_string($body['kind']??null)) { throw new \InvalidArgumentException('Invalid label'); }
   return $this->json($this->media->createLabel($body['kind'],$body['name']),201);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid label'],422); }
 }
 #[Route('/api/v1/admin/media/{id}/labels',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function assetLabels(string $id): JsonResponse
 {
  $items=$this->media->assetLabels($id);
  return $items===null?$this->json(['error'=>'Not found'],404):$this->json(['items'=>$items]);
 }
 #[Route('/api/v1/admin/media/{id}/labels',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function replaceLabels(string $id,Request $request): JsonResponse
 {
  if (strlen($request->getContent())>8192) { return $this->json(['error'=>'Request too large'],413); }
  try {
   $body=$request->toArray();
   if (!is_array($body['ids']??null)) { throw new \InvalidArgumentException('Invalid labels'); }
   return $this->json(['items'=>$this->media->replaceLabels($id,$body['ids'])]);
  } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) { return $this->json(['error'=>'Invalid label assignment'],422); }
 }
 #[Route('/api/v1/admin/media/integrity',methods:['GET'])]
 public function integrity(Request $request): JsonResponse { return $this->json($this->media->integrity($request->query->getInt('page',1))); }
 private function serve(?array $file,?Request $publicRequest=null): Response
 {
  if ($file===null) { return $this->json(['error'=>'Not found'],404); }
  $response=new BinaryFileResponse($file['path'],200,['Content-Type'=>$file['mime'],'X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox",'Cache-Control'=>'private, no-store'],false);
  $response->setContentDisposition($file['mime']==='application/pdf'?ResponseHeaderBag::DISPOSITION_ATTACHMENT:ResponseHeaderBag::DISPOSITION_INLINE,$file['filename']);
  // Revalidate every public request: unpublishing must never leave a fresh cached response.
  if ($publicRequest!==null&&$file['mime']!=='application/pdf') {
   $response->setPublic();
   $response->setMaxAge(0);
   $response->headers->addCacheControlDirective('must-revalidate');
   $response->headers->addCacheControlDirective('no-cache');
   $response->headers->removeCacheControlDirective('no-store');
   $response->setEtag($file['etag']);
   $response->isNotModified($publicRequest);
  }
  return $response;
 }
 #[Route('/api/v1/admin/media/{id}/file',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function privateFile(string $id): Response { return $this->serve($this->media->file($id)); }
 #[Route('/api/v1/admin/media/{id}/thumbnail',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function thumbnail(string $id): Response { return $this->serve($this->media->file($id,thumbnail:true)); }
 #[Route('/api/v1/media/{id}.{extension}',requirements:['id'=>'[a-f0-9]{32}','extension'=>'jpg|png|webp|pdf'],methods:['GET'])]
 public function publicFile(string $id,string $extension,Request $request): Response { return $this->serve($this->media->file($id,true,$extension),$request); }
}
