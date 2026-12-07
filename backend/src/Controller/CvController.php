<?php
declare(strict_types=1);
namespace App\Controller;
use App\Cv\CvService;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class CvController
{
 public function __construct(private CvService $cv) {}
 private function json(array $data,int $status=200): JsonResponse { return new JsonResponse($data,$status,['Cache-Control'=>'no-store']); }
 #[Route('/api/v1/admin/cv/{locale}/{template}/generate',requirements:['locale'=>'de|en','template'=>'premium|ats'],methods:['POST'])]
 public function generate(string $locale,string $template,#[CurrentUser] AdminUser $user): JsonResponse { return $this->json($this->cv->generate($locale,$template,$user->id),201); }
 #[Route('/api/v1/admin/cv',methods:['GET'])]
 public function history(): JsonResponse { return $this->json(['items'=>$this->cv->history()]); }
 #[Route('/api/v1/admin/cv/{id}/publish',requirements:['id'=>'[a-f0-9]{32}'],methods:['POST'])]
 public function publish(string $id): JsonResponse { return $this->cv->publish($id)?$this->json(['status'=>'published']):$this->json(['error'=>'Not found'],404); }
 #[Route('/api/v1/admin/cv/{locale}/{template}/publication',requirements:['locale'=>'de|en','template'=>'premium|ats'],methods:['DELETE'])]
 public function unpublish(string $locale,string $template): JsonResponse { $this->cv->unpublish($locale,$template); return $this->json(['status'=>'unpublished']); }
 #[Route('/api/v1/admin/cv/{id}/file',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function privateFile(string $id): Response { return $this->serve($id); }
 #[Route('/api/v1/cv/{locale}/{template}.pdf',requirements:['locale'=>'de|en','template'=>'premium|ats'],methods:['GET'])]
 public function publicFile(string $locale,string $template): Response { return $this->serve($this->cv->publicId($locale,$template)); }
 private function serve(?string $id): Response
 {
  $item=$id===null?null:$this->cv->find($id); $path=$id===null?null:$this->cv->path($id);
  if ($item===null||$path===null) { return $this->json(['error'=>'Not found'],404); }
  $response=new BinaryFileResponse($path,200,['Content-Type'=>'application/pdf','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'],false);
  $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT,'Rami-Aouinti-'.$item['locale'].'-'.$item['template'].'.pdf'); return $response;
 }
}
