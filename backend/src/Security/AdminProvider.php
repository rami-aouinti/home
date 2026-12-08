<?php
declare(strict_types=1);
namespace App\Security;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
final readonly class AdminProvider implements UserProviderInterface
{
 public function __construct(private Connection $db) {}
 public function loadUserByIdentifier(string $identifier): AdminUser
 {
  $row=$this->db->fetchAssociative('SELECT id, email, password_hash, workspace_enabled FROM portfolio_admin WHERE email = ? AND enabled = 1', [strtolower(trim($identifier))]);
  if ($row === false) { throw new UserNotFoundException(); }
  return new AdminUser((int)$row['id'], $row['email'], $row['password_hash'],(bool)$row['workspace_enabled']);
 }
 public function refreshUser(UserInterface $user): UserInterface
 {
  if (!$user instanceof AdminUser) { throw new UnsupportedUserException(); }
  return $this->loadUserByIdentifier($user->getUserIdentifier());
 }
 public function supportsClass(string $class): bool { return $class === AdminUser::class; }
}
