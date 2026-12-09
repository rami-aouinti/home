<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
final class VaultRoutingMode {
 public function isolated():bool {
  $mode=getenv('WORKSPACE_VAULT_REPOSITORY')?:'legacy';
  if(!in_array($mode,['legacy','isolated'],true))throw new \RuntimeException('Invalid vault repository mode');
  if($mode==='isolated'&&getenv('WORKSPACE_VAULT_ENABLED')==='1')throw new \RuntimeException('Isolated metadata preview requires transfers disabled');
  return $mode==='isolated';
 }
}
