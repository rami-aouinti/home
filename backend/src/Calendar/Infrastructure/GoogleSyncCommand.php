<?php
declare(strict_types=1);
namespace App\Calendar\Infrastructure;
use App\Calendar\Google\GoogleSyncRunner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:google-calendar:sync',description:'Synchronize due selected Google calendars')]
final class GoogleSyncCommand extends Command
{
 public function __construct(private readonly GoogleSyncRunner $runner){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int {
  $result=$this->runner->runDue();$output->writeln(json_encode($result,JSON_THROW_ON_ERROR));return $result['failed']>0?Command::FAILURE:Command::SUCCESS;
 }
}
