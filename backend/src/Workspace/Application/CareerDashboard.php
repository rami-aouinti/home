<?php
declare(strict_types=1);
namespace App\Workspace\Application;
use App\Recruiter\RecruiterStore;
final readonly class CareerDashboard implements DashboardContributor
{
 public function __construct(private RecruiterStore $recruiter) {}
 public function key(): string { return 'career'; }
 public function read(int $owner,\DateTimeImmutable $from,\DateTimeImmutable $until): array
 {
  // Legacy recruiter data is shared across portfolio administrators.
  return $this->recruiter->dashboard($from->format('Y-m-d H:i:s'),$until->format('Y-m-d H:i:s'));
 }
}
