<?php
declare(strict_types=1);
namespace App\Security;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
final readonly class AdminTokenHandler implements AccessTokenHandlerInterface
{
 public function __construct(private AdminTokens $tokens) {}
 public function getUserBadgeFrom(string $accessToken): UserBadge
 {
  $identifier=$this->tokens->identifier($accessToken);
  if ($identifier === null) { throw new BadCredentialsException('Invalid credentials.'); }
  return new UserBadge($identifier);
 }
}
