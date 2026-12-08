<?php
declare(strict_types=1);
namespace App\Security;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
final readonly class AdminUser implements UserInterface, PasswordAuthenticatedUserInterface
{
 public function __construct(public int $id, private string $identifier, private string $password, private bool $workspaceEnabled=false) {}
 public function getUserIdentifier(): string { return $this->identifier; }
 public function getPassword(): string { return $this->password; }
 public function getRoles(): array { return $this->workspaceEnabled?['ROLE_ADMIN','ROLE_WORKSPACE']:['ROLE_ADMIN']; }
 public function eraseCredentials(): void {}
}
