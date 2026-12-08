<?php
declare(strict_types=1);
namespace App\Workspace\Application;
interface DashboardContributor
{
 public function key(): string;
 public function read(int $owner,\DateTimeImmutable $from,\DateTimeImmutable $until): array;
}
