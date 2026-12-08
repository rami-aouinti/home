<?php
declare(strict_types=1);
namespace App\Task\Application;
use App\Task\Infrastructure\TaskStore;
use App\Workspace\Application\DashboardContributor;
use App\Workspace\Infrastructure\WorkspaceStore;
final readonly class TaskDashboard implements DashboardContributor
{
 public function __construct(private TaskStore $tasks,private WorkspaceStore $workspace) {}
 public function key(): string { return 'tasks'; }
 public function read(int $owner,\DateTimeImmutable $from,\DateTimeImmutable $until): array
 {
  $zone=new \DateTimeZone($this->workspace->preferences($owner)['preferences']['timezone']);
  return $this->tasks->dashboard($owner,$from->setTimezone($zone)->format('Y-m-d'),$from->format('Y-m-d H:i:s'),$until->format('Y-m-d H:i:s'));
 }
}
