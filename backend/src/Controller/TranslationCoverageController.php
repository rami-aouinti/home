<?php
declare(strict_types=1);
namespace App\Controller;
use App\Translation\TranslationCoverage;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class TranslationCoverageController
{
 #[Route('/api/v1/admin/translation/coverage',methods:['GET'])]
 public function coverage(TranslationCoverage $coverage): JsonResponse { return new JsonResponse($coverage->report(),200,['Cache-Control'=>'no-store']); }
}
