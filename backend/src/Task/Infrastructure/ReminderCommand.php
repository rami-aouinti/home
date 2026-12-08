<?php
declare(strict_types=1);
namespace App\Task\Infrastructure;
use App\Task\Application\ReminderRunner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:tasks:remind',description:'Deliver due task reminders to the private notification center')]
final class ReminderCommand extends Command
{
 public function __construct(private readonly ReminderRunner $runner){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output): int {
  $output->writeln('Notifications created: '.$this->runner->run());return Command::SUCCESS;
 }
}
