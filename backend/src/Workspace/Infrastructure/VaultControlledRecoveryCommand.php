<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputArgument,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:vault:recover',description:'Offline single-object recovery or upward quota correction; stop all writers first')]
final class VaultControlledRecoveryCommand extends Command {
 public function __construct(private readonly VaultControlledRecovery $recovery){parent::__construct();}
 protected function configure():void{
  $this->addArgument('owner',InputArgument::REQUIRED)->addOption('document',null,InputOption::VALUE_REQUIRED)->addOption('object',null,InputOption::VALUE_REQUIRED)->addOption('quota',null,InputOption::VALUE_NONE)->addOption('apply',null,InputOption::VALUE_NONE,'Actually commit verified object or increase quota ledger');
 }
 protected function execute(InputInterface $input,OutputInterface $output):int{
  try{
   $owner=filter_var($input->getArgument('owner'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
   if($owner===false)throw new \InvalidArgumentException('Invalid owner');
   $doc=$input->getOption('document');$object=$input->getOption('object');$apply=(bool)$input->getOption('apply');
   if($input->getOption('quota')){if($doc!==null||$object!==null)throw new \InvalidArgumentException('Ambiguous operation');$r=$this->recovery->reconcileQuota($owner,$apply);}
   else{if(!is_string($doc)||!is_string($object))throw new \InvalidArgumentException('Object identity required');$r=$this->recovery->recover($owner,$doc,$object,$apply);}
   $output->writeln(json_encode($r,JSON_THROW_ON_ERROR));return Command::SUCCESS;
  }catch(\Throwable){$output->writeln('{"status":"blocked"}');return Command::FAILURE;}
 }
}
