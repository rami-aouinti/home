<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:vault:audit',description:'Read-only vault consistency audit; run while API is quiesced')]
final class VaultAuditCommand extends Command {
 public function __construct(private readonly VaultIntegrityAudit $audit){parent::__construct();}
 protected function configure():void{$this->addOption('verify-content',null,InputOption::VALUE_NONE,'Authenticate and inspect encrypted objects; requires configured keys');}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $r=$this->audit->run((bool)$input->getOption('verify-content'));$output->writeln(json_encode($r,JSON_THROW_ON_ERROR));
  return $r['storageUnavailable']||$r['quotaMismatches']||$r['pending']||$r['missing']||$r['invalid']||$r['orphanObjects']||$r['temporaryFiles']?Command::FAILURE:Command::SUCCESS;
 }
}
