<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Workspace\Infrastructure\GoogleSearchReport;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
final readonly class GoogleSearchController
{
 public function __construct(private GoogleSearchReport $report){}
 #[Route('/api/v1/admin/workspace/seo/search',methods:['GET'])]
 public function read(Request $request):JsonResponse
 {
  $days=$request->query->get('days','30');
  if(!in_array($days,['7','30','90'],true)){return new JsonResponse(['error'=>'Invalid period'],422,['Cache-Control'=>'no-store']);}
  try{return new JsonResponse($this->report->read((int)$days),200,['Cache-Control'=>'no-store']);}
  catch(\Throwable){return new JsonResponse(['status'=>'unavailable','error'=>'Search Console reporting unavailable'],503,['Cache-Control'=>'no-store']);}
 }
}
