<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:vault:scan',description:'Scan one quarantined vault object offline')]
final class VaultScanCommand extends Command {
 public function __construct(private readonly VaultScanRunner $runner,private readonly VaultRoutingMode $mode){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int{
  $result=$this->mode->isolated()?['status'=>'disabled']:$this->runner->run();$output->writeln(json_encode($result,JSON_THROW_ON_ERROR));return $result['status']==='error'?Command::FAILURE:Command::SUCCESS;
 }
}
