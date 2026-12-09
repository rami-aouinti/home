<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:vault:cutover-plan',description:'Read-only vault schema migration inventory')]
final class VaultCutoverCommand extends Command {
 public function __construct(private readonly VaultCutoverPlan $plan){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  try{$r=$this->plan->inspect();}catch(\Throwable){$output->writeln('{"status":"unavailable","transfersEnabled":false}');return Command::FAILURE;}
  $output->writeln(json_encode($r,JSON_THROW_ON_ERROR));return $r['emptyBinarySource']&&$r['emptyTarget']?Command::SUCCESS:Command::FAILURE;
 }
}
