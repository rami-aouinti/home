<?php
declare(strict_types=1);
namespace App\Calendar\Presentation\Http;
use App\Calendar\Domain\EventRules;
use App\Calendar\Infrastructure\CalendarStore;
use App\Security\AdminUser;
use App\Workspace\Infrastructure\WorkspaceStore;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/api/v1/admin/workspace/calendar/events')]
final readonly class CalendarController
{
 public function __construct(private CalendarStore $store,private WorkspaceStore $workspace,private \App\Calendar\Application\UnifiedSchedule $schedule) {}
 private function json(array $data,int $status=200): JsonResponse {return new JsonResponse($data,$status,['Cache-Control'=>'no-store']);}
 private function handle(callable $fn): JsonResponse {try {return $fn();}catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException $e) {return $this->json(['error'=>'Invalid calendar request: '.$e->getMessage()],422);}}
 private function zone(AdminUser $user): \DateTimeZone {return new \DateTimeZone($this->workspace->preferences($user->id)['preferences']['timezone']);}
 private function body(Request $r): array {if (strlen($r->getContent())>24000) {throw new \InvalidArgumentException('Request too large');}return $r->toArray();}
 #[Route('',methods:['GET'])]
 public function list(Request $r,#[CurrentUser] AdminUser $user): JsonResponse {
  return $this->handle(function()use($r,$user){$q=$r->query->all();$zone=new \DateTimeZone($this->workspace->preferences($user->id)['preferences']['timezone']);return $this->json($this->schedule->read($user->id,EventRules::date($q['from']??null),EventRules::date($q['until']??null),$zone));});
 }
 #[Route('/opportunities',methods:['GET'])]
 public function opportunities(Request $r,#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(fn()=>$this->json(['items'=>$this->schedule->opportunities($r->query->getString('q',''))]));}
 #[Route('',methods:['POST'])]
 public function create(Request $r,#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(fn()=>$this->json($this->store->save($user->id,null,$this->body($r),$this->zone($user))??[],201));}
 #[Route('/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function update(string $id,Request $r,#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(function()use($id,$r,$user){$v=$this->store->save($user->id,$id,$this->body($r),$this->zone($user));return $v===null?$this->json(['error'=>'Revision conflict or missing event'],409):$this->json($v);});}
 #[Route('/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['DELETE'])]
 public function delete(string $id,Request $r,#[CurrentUser] AdminUser $user): JsonResponse {return $this->handle(fn()=>$this->store->delete($user->id,$id,EventRules::revision($this->body($r)['revision']??null))?$this->json(['status'=>'deleted']):$this->json(['error'=>'Revision conflict or missing event'],409));}
}
