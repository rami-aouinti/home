<?php
declare(strict_types=1);
namespace App\Controller;
use App\Security\AdminUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
final readonly class PortfolioAppearanceController {
 private const THEMES=['emerald','ocean','violet','amber','graphite','rose','midnight','nordic','cyber','gold','forest','coral','sapphire','cherry','mono','lavender','arctic','mocha'];
 public function __construct(private Connection $db){}
 private function state():array {
  $row=$this->db->fetchAssociative('SELECT theme,revision,primary_color,secondary_color,dark_primary_color,dark_secondary_color FROM portfolio_appearance WHERE id=1');
  if(!$row||!in_array($row['theme'],self::THEMES,true))throw new \RuntimeException('Appearance unavailable');
  return ['theme'=>$row['theme'],'revision'=>(int)$row['revision'],'primary'=>$row['primary_color'],'secondary'=>$row['secondary_color'],'darkPrimary'=>$row['dark_primary_color'],'darkSecondary'=>$row['dark_secondary_color']];
 }
 private function response(array $body,int $status=200):JsonResponse{return new JsonResponse($body,$status,['Cache-Control'=>'no-store']);}
 #[Route('/api/v1/appearance',methods:['GET'])]
 public function publicTheme():JsonResponse{$state=$this->state();unset($state['revision']);return $this->response($state);}
 #[Route('/api/v1/admin/appearance',methods:['GET'])]
 #[IsGranted('ROLE_ADMIN')]
 public function get():JsonResponse{return $this->response($this->state());}
 #[Route('/api/v1/admin/appearance',methods:['PUT'])]
 #[IsGranted('ROLE_ADMIN')]
 public function save(Request $request,#[CurrentUser] AdminUser $user):JsonResponse{
  if(strlen($request->getContent())>1024)return $this->response(['error'=>'Request too large'],413);
  try{$body=$request->toArray();}catch(\Exception){return $this->response(['error'=>'Invalid JSON'],400);}
  $theme=$body['theme']??null;$revision=$body['revision']??null;
  if(!is_string($theme)||!in_array($theme,self::THEMES,true)||!is_int($revision)||$revision<1)return $this->response(['error'=>'Invalid appearance settings'],422);
  $colors=[];foreach(['primary','secondary','darkPrimary','darkSecondary'] as $key){$value=$body[$key]??null;if($value!==null&&(!is_string($value)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$value)))return $this->response(['error'=>'Invalid color'],422);$colors[]=$value;}
  if($this->db->executeStatement('UPDATE portfolio_appearance SET theme=?,primary_color=?,secondary_color=?,dark_primary_color=?,dark_secondary_color=?,revision=revision+1,updated_at=UTC_TIMESTAMP(),updated_by=? WHERE id=1 AND revision=?',[$theme,...$colors,$user->id,$revision])!==1)return $this->response(['error'=>'Revision conflict; reload appearance'],409);
  return $this->get();
 }
}
