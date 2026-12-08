<?php
declare(strict_types=1);
namespace App\Task\Presentation\Http;
use App\Security\AdminUser;
use App\Task\Domain\TaskRules;
use App\Task\Infrastructure\TaskStore;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
#[Route('/api/v1/admin/workspace')]
final readonly class TaskController
{
 public function __construct(private TaskStore $store,private \App\Workspace\Infrastructure\WorkspaceStore $workspace) {}
 private function json(array $data,int $status=200): JsonResponse { return new JsonResponse($data,$status,['Cache-Control'=>'no-store']); }
 private function body(Request $r): array { if (strlen($r->getContent())>65536) { throw new \InvalidArgumentException('Request too large'); }try { return $r->toArray(); }catch (\Symfony\Component\HttpFoundation\Exception\JsonException $e) { throw new \InvalidArgumentException('Invalid JSON'); } }
 private function handle(callable $fn): JsonResponse { try { return $fn(); }catch (\InvalidArgumentException $e) { return $this->json(['error'=>$e->getMessage()],422); } }
 #[Route('/projects',methods:['GET'])]
 public function projects(#[CurrentUser] AdminUser $user): JsonResponse { return $this->json(['items'=>$this->store->projects($user->id)]); }
 #[Route('/projects',methods:['POST'])]
 public function createProject(Request $r,#[CurrentUser] AdminUser $user): JsonResponse { return $this->handle(fn()=>$this->json($this->store->saveProject($user->id,null,$this->body($r))??[],201)); }
 #[Route('/projects/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function updateProject(string $id,Request $r,#[CurrentUser] AdminUser $user): JsonResponse { return $this->handle(function()use($id,$r,$user){$v=$this->store->saveProject($user->id,$id,$this->body($r));return $v===null?$this->json(['error'=>'Revision conflict or missing project'],409):$this->json($v);}); }
 #[Route('/projects/{id}/archive',requirements:['id'=>'[a-f0-9]{32}'],methods:['PATCH'])]
 public function archive(string $id,Request $r,#[CurrentUser] AdminUser $user): JsonResponse { return $this->handle(function()use($id,$r,$user){$b=$this->body($r);if (!is_bool($b['archived']??null)) { throw new \InvalidArgumentException('Archive flag required'); }return $this->store->archiveProject($user->id,$id,TaskRules::revision($b['revision']??null),$b['archived'])?$this->json(['status'=>'updated']):$this->json(['error'=>'Revision conflict or missing project'],409);}); }
 #[Route('/tasks',methods:['GET'])]
 public function tasks(Request $r,#[CurrentUser] AdminUser $user): JsonResponse { return $this->handle(fn()=>$this->json($this->store->list($user->id,['date'=>(new \DateTimeImmutable('now',new \DateTimeZone($this->workspace->preferences($user->id)['preferences']['timezone'])))->format('Y-m-d')]+$r->query->all(),max(1,min(1000,$r->query->getInt('page',1)))))); }
 #[Route('/tasks',methods:['POST'])]
 public function create(Request $r,#[CurrentUser] AdminUser $user): JsonResponse { return $this->handle(fn()=>$this->json($this->store->save($user->id,null,$this->body($r))??[],201)); }
 #[Route('/tasks/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['PUT'])]
 public function update(string $id,Request $r,#[CurrentUser] AdminUser $user): JsonResponse { return $this->handle(function()use($id,$r,$user){$v=$this->store->save($user->id,$id,$this->body($r));return $v===null?$this->json(['error'=>'Revision conflict or missing task'],409):$this->json($v);}); }
 #[Route('/tasks/{id}/stage',requirements:['id'=>'[a-f0-9]{32}'],methods:['PATCH'])]
 public function move(string $id,Request $r,#[CurrentUser] AdminUser $user): JsonResponse { return $this->handle(function()use($id,$r,$user){$b=$this->body($r);$v=$this->store->move($user->id,$id,TaskRules::text($b['status']??null,16,true),TaskRules::revision($b['revision']??null));return $v===null?$this->json(['error'=>'Revision conflict or missing task'],409):$this->json($v);}); }
 #[Route('/tasks/{id}/history',requirements:['id'=>'[a-f0-9]{32}'],methods:['GET'])]
 public function history(string $id,#[CurrentUser] AdminUser $user): JsonResponse { $v=$this->store->history($user->id,$id);return $v===null?$this->json(['error'=>'Not found'],404):$this->json(['items'=>$v]); }
 #[Route('/tasks/{id}',requirements:['id'=>'[a-f0-9]{32}'],methods:['DELETE'])]
 public function delete(string $id,Request $r,#[CurrentUser] AdminUser $user): JsonResponse { return $this->handle(fn()=>$this->store->delete($user->id,$id,TaskRules::revision($this->body($r)['revision']??null))?$this->json(['status'=>'deleted']):$this->json(['error'=>'Revision conflict or missing task'],409)); }
}
