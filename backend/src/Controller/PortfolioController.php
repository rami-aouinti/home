<?php
declare(strict_types=1);
namespace App\Controller;
use App\Profile\ProfileReader;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class PortfolioController
{
 #[Route('/health/live', methods: ['GET'])]
 public function live(): JsonResponse { return new JsonResponse(['status'=>'up']); }
 #[Route('/health/ready', methods: ['GET'])]
 public function ready(Connection $db): JsonResponse
 {
  try { foreach (['portfolio_appearance','portfolio_profile','portfolio_profile_draft','portfolio_admin','portfolio_admin_token','portfolio_career','portfolio_technology','portfolio_project','portfolio_translation','portfolio_media','portfolio_cv','portfolio_cv_publication','portfolio_contact','portfolio_opportunity','portfolio_cv_requests','workspace_preferences','workspace_notification','workspace_security_audit','workspace_project','workspace_task','workspace_task_event','workspace_task_reminder','workspace_calendar_event','workspace_calendar_reminder','workspace_google_connection','workspace_google_oauth_state','workspace_google_event','workspace_google_sync_source','workspace_google_sync_run','workspace_career_reminder','workspace_interview','workspace_company','workspace_recruiter','workspace_recruiter_exchange','workspace_career_goal','workspace_document_record','workspace_vault_quota','workspace_vault_object','workspace_vault_attachment','workspace_document_version','workspace_vault_selection','workspace_vault_selection_event','workspace_document_application','workspace_document_interview','workspace_document_reminder','workspace_vault_scan_event','workspace_vault_document_pin'] as $table) { $db->executeQuery('SELECT 1 FROM '.$table.' LIMIT 1')->free(); } return new JsonResponse(['status'=>'up']); }
  catch (\Throwable) { return new JsonResponse(['status'=>'unavailable'],503); }
 }
 #[Route('/api/v1/profile/{locale}', requirements: ['locale'=>'de|en'], methods: ['GET'])]
 public function profile(string $locale, ProfileReader $reader): JsonResponse
 {
  $profile=$reader->find($locale);
  if ($profile===null) { return new JsonResponse(['error'=>'Profile not found'],404); }
  return new JsonResponse($profile,200,['Cache-Control'=>'public, max-age=60']);
 }
}
