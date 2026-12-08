<?php
declare(strict_types=1);
namespace App\Calendar\Presentation\Http;
use App\Calendar\Google\ConnectionStore;
use App\Calendar\Google\GoogleConfig;
use App\Security\AdminUser;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
final readonly class GoogleStatusController
{
 public function __construct(private GoogleConfig $config,private ConnectionStore $connections) {}
 #[Route('/api/v1/admin/workspace/calendar/google/status',methods:['GET'])]
 public function status(#[CurrentUser] AdminUser $user): JsonResponse {
  return new JsonResponse(['enabled'=>$this->config->enabled(),'authorizationAvailable'=>false,'mode'=>'read-only']+$this->connections->status($user->id),200,['Cache-Control'=>'no-store']);
 }
}
