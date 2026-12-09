<?php
declare(strict_types=1);
namespace App\Controller;
use App\Project\ProjectSeo;
use App\Project\ProjectStore;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final readonly class ProjectSeoController
{
 public function __construct(private ProjectStore $store){}
 private function items(string $locale): array {return $this->store->read($locale)['project']['items']??[];}
 #[Route('/projects/{id}',name:'project_seo_de',requirements:['id'=>'[A-Za-z0-9_-]{1,64}'],defaults:['locale'=>'de'],methods:['GET'])]
 #[Route('/en/projects/{id}',name:'project_seo_en',requirements:['id'=>'[A-Za-z0-9_-]{1,64}'],defaults:['locale'=>'en'],methods:['GET'])]
 public function page(string $id,string $locale): Response
 {
  $p=ProjectSeo::find($this->items($locale),$id);
  $headers=['Content-Type'=>'text/html; charset=UTF-8','Cache-Control'=>'no-store','Content-Security-Policy'=>"default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'"];
  if(!$p)return new Response('<!doctype html><html><head><meta name="robots" content="noindex"><title>Project not found</title></head><body><h1>Project not found</h1><a href="/">Home</a></body></html>',404,$headers+['X-Robots-Tag'=>'noindex']);
  return new Response(ProjectSeo::page($p,$locale,ProjectSeo::find($this->items($locale==='en'?'de':'en'),$id)!==null),200,$headers);
 }
 #[Route('/sitemap.xml',name:'project_sitemap',methods:['GET'])]
 public function sitemap(): Response {return new Response(ProjectSeo::sitemap($this->items('de'),$this->items('en')),200,['Content-Type'=>'application/xml; charset=UTF-8','Cache-Control'=>'no-store']);}
}
