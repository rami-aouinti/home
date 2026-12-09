<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:vault:recovery-plan',description:'Read-only isolated recovery diagnostics; stop all writers first')]
final class VaultRecoveryCommand extends Command {
 public function __construct(private readonly VaultRecoveryPlanner $planner){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  try{$r=$this->planner->inspect();}catch(\Throwable){$output->writeln('{"status":"unavailable","changesApplied":false}');return Command::FAILURE;}
  $output->writeln(json_encode($r,JSON_THROW_ON_ERROR));return $r['requiresManualReview']?Command::FAILURE:Command::SUCCESS;
 }
}
