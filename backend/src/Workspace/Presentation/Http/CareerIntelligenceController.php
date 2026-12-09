<?php
declare(strict_types=1);
namespace App\Workspace\Presentation\Http;
use App\Recruiter\CareerIntelligence;
use App\Security\AdminUser;
use App\Workspace\Infrastructure\WorkspaceStore;
use Symfony\Component\HttpFoundation\{Request,JsonResponse,StreamedResponse,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/api/v1/admin/workspace/career/intelligence')]
final readonly class CareerIntelligenceController {
 public function __construct(private CareerIntelligence $career,private WorkspaceStore $workspace){}
 private function json(array $data,int $status=200):JsonResponse{return new JsonResponse($data,$status,['Cache-Control'=>'no-store']);}
 #[Route('',methods:['GET'])]
 public function report(#[CurrentUser] AdminUser $user):JsonResponse{return $this->json($this->career->report($user->id,new \DateTimeZone($this->workspace->preferences($user->id)['preferences']['timezone'])));}
 #[Route('/goal',methods:['PUT'])]
 public function goal(Request $r,#[CurrentUser] AdminUser $user):JsonResponse{
  try{if(strlen($r->getContent())>2048)throw new \InvalidArgumentException('Request too large');$g=$this->career->saveGoal($user->id,$r->toArray());return $g===null?$this->json(['error'=>'Goal revision conflict'],409):$this->json($g);}catch(\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e){return $this->json(['error'=>$e->getMessage()],422);}
 }
 #[Route('/export',methods:['GET'])]
 public function export():Response{
  try{$data=$this->career->export();}catch(\InvalidArgumentException $e){return $this->json(['error'=>$e->getMessage()],422);}
  return new StreamedResponse(static function()use($data):void{$out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,$data['columns'],';','"','');foreach($data['rows'] as $row)fputcsv($out,array_map(CareerIntelligence::csvCell(...),array_values($row)),';','"','');fclose($out);},200,['Content-Type'=>'text/csv; charset=utf-8','Content-Disposition'=>'attachment; filename="career-applications.csv"','Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff']);
 }
}
