<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use App\Workspace\Infrastructure\VaultTransferGate;
$gate=new VaultTransferGate();
if($gate->enabled())throw new RuntimeException('Unexpected transfer activation');
putenv('WORKSPACE_VAULT_REPOSITORY=isolated');
foreach(['WORKSPACE_VAULT_ENABLED','WORKSPACE_VAULT_ISOLATED_INTERNAL','WORKSPACE_VAULT_SCAN_ENABLED','WORKSPACE_VAULT_HTTP_TRANSFERS'] as $name)putenv($name.'=1');
if($gate->enabled())throw new RuntimeException('Release interlock bypassed');
echo "Vault transfer interlock checks passed\n";
