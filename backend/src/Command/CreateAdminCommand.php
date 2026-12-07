<?php
declare(strict_types=1);
namespace App\Command;
use App\Security\AdminUser;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
#[AsCommand(name:'portfolio:admin:create',description:'Create an administrator without default credentials')]
final class CreateAdminCommand extends Command
{
 public function __construct(private readonly Connection $db,private readonly UserPasswordHasherInterface $hasher) { parent::__construct(); }
 protected function configure(): void { $this->addArgument('email',InputArgument::REQUIRED); }
 protected function execute(InputInterface $input,OutputInterface $output): int
 {
  $email=strtolower(trim((string)$input->getArgument('email')));
  if (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254) { $output->writeln('<error>Invalid email</error>'); return self::INVALID; }
  if ($this->db->fetchOne('SELECT id FROM portfolio_admin WHERE email=?',[$email])!==false) { $output->writeln('<error>Administrator already exists</error>'); return self::FAILURE; }
  if ($input->isInteractive()) {
   $q=new Question('Password (minimum 14 characters): '); $q->setHidden(true); $q->setHiddenFallback(false);
   $password=$this->getHelper('question')->ask($input,$output,$q);
   $confirmation=new Question('Confirm password: '); $confirmation->setHidden(true); $confirmation->setHiddenFallback(false);
   $confirm=$this->getHelper('question')->ask($input,$output,$confirmation);
   if ($password!==$confirm) { $output->writeln('<error>Passwords do not match</error>'); return self::INVALID; }
  } else { $password=getenv('PORTFOLIO_ADMIN_PASSWORD'); }
  if (!is_string($password)||strlen($password)<14||strlen($password)>72) { $output->writeln('<error>Password must be 14–72 bytes</error>'); return self::INVALID; }
  $hash=$this->hasher->hashPassword(new AdminUser(0,$email,''),$password);
  $this->db->insert('portfolio_admin',['email'=>$email,'password_hash'=>$hash,'enabled'=>1]);
  $output->writeln('<info>Administrator created</info>'); return self::SUCCESS;
 }
}
