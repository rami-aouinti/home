<?php
declare(strict_types=1);
namespace App\Calendar\Infrastructure;
use App\Calendar\Application\CalendarReminderRunner;
use App\Task\Application\ReminderRunner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:reminders:run',description:'Deliver calendar and task reminders')]
final class CalendarReminderCommand extends Command
{
 public function __construct(private readonly CalendarReminderRunner $calendar,private readonly ReminderRunner $tasks,private readonly \App\Recruiter\FollowUpRunner $career,private readonly \App\Workspace\Infrastructure\DocumentReminderRunner $documents){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output): int {
  $output->writeln('Calendar notifications: '.$this->calendar->run());
  $output->writeln('Task notifications: '.$this->tasks->run());
  $output->writeln('Career notifications: '.$this->career->run());
  $output->writeln('Document notifications: '.$this->documents->run());return Command::SUCCESS;
 }
}
