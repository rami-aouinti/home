<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:vault:cutover-check',description:'Offline metadata preview eligibility; no production changes')]
final class VaultCutoverGuardCommand extends Command {
 public function __construct(private readonly VaultCutoverGuard $guard){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  try{$r=$this->guard->inspect();}catch(\Throwable){$output->writeln('{"status":"blocked","transfersEnabled":false,"changesApplied":false}');return Command::FAILURE;}
  $output->writeln(json_encode($r,JSON_THROW_ON_ERROR));return $r['metadataPreviewEligible']?Command::SUCCESS:Command::FAILURE;
 }
}
