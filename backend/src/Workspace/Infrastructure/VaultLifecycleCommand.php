<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:vault:lifecycle-check',description:'Read-only comparison of document pins and isolated registry; quiesce writers first')]
final class VaultLifecycleCommand extends Command {
 public function __construct(private readonly VaultDocumentLifecycle $lifecycle){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  try{$r=$this->lifecycle->inspect();}catch(\Throwable){$output->writeln('{"status":"unavailable","transfersEnabled":false}');return Command::FAILURE;}
  $output->writeln(json_encode($r,JSON_THROW_ON_ERROR));return $r['missingRegistry']||$r['orphanRegistry']?Command::FAILURE:Command::SUCCESS;
 }
}
