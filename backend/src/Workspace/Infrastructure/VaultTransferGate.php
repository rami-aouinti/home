<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
final class VaultTransferGate {
 /** Release interlock: deliberately not configurable until the activation review. */
 private const RELEASE_APPROVED=false;
 public function enabled():bool {
  return self::RELEASE_APPROVED
   &&getenv('WORKSPACE_VAULT_REPOSITORY')==='isolated'
   &&getenv('WORKSPACE_VAULT_ENABLED')==='1'
   &&getenv('WORKSPACE_VAULT_ISOLATED_INTERNAL')==='1'
   &&getenv('WORKSPACE_VAULT_SCAN_ENABLED')==='1'
   &&getenv('WORKSPACE_VAULT_HTTP_TRANSFERS')==='1';
 }
}
