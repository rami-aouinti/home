<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:vault:database-check',description:'Check staged vault database credentials without modifying data')]
final class VaultDatabaseCommand extends Command {
 public function __construct(private readonly VaultDatabaseBoundary $boundary){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  try{$r=$this->boundary->inspect();}catch(\Throwable){$output->writeln('{"status":"unavailable","transfersEnabled":false}');return Command::FAILURE;}
  $output->writeln(json_encode($r,JSON_THROW_ON_ERROR));return $r['schemaCorrect']&&$r['accountCorrect']&&$r['minimalGrants']&&$r['portfolioReadDenied']?Command::SUCCESS:Command::FAILURE;
 }
}
