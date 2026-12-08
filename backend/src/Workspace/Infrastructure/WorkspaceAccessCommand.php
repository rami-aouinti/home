<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'workspace:access',description:'Grant or revoke private workspace access for an existing administrator')]
final class WorkspaceAccessCommand extends Command
{
 public function __construct(private readonly Connection $db) { parent::__construct(); }
 protected function configure(): void { $this->addArgument('email',InputArgument::REQUIRED)->addArgument('action',InputArgument::REQUIRED,'grant or revoke'); }
 protected function execute(InputInterface $input,OutputInterface $output): int
 {
  $email=strtolower(trim((string)$input->getArgument('email')));$action=$input->getArgument('action');
  if (!in_array($action,['grant','revoke'],true)) { $output->writeln('Action must be grant or revoke.');return Command::INVALID; }
  $result=$this->db->transactional(function () use ($email,$action): bool {
   $row=$this->db->fetchAssociative('SELECT id,enabled FROM portfolio_admin WHERE email=? FOR UPDATE',[$email]);
   if ($row===false||($action==='grant'&&!(bool)$row['enabled'])) { return false; }
   $this->db->update('portfolio_admin',['workspace_enabled'=>$action==='grant'?1:0],['id'=>$row['id']]);
   if ($action==='revoke') { $this->db->delete('portfolio_admin_token',['admin_id'=>$row['id']]); }
   return true;
  });
  if (!$result) { $output->writeln('Eligible administrator not found.');return Command::FAILURE; }
  $output->writeln('Workspace access updated.');return Command::SUCCESS;
 }
}
