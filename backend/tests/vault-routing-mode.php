<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use App\Workspace\Infrastructure\VaultRoutingMode;
$m=new VaultRoutingMode();putenv('WORKSPACE_VAULT_REPOSITORY');putenv('WORKSPACE_VAULT_ENABLED=0');
if($m->isolated())throw new RuntimeException('Default routing');
putenv('WORKSPACE_VAULT_REPOSITORY=isolated');
if(!$m->isolated())throw new RuntimeException('Isolated routing');
foreach(['isolated','invalid'] as $mode){putenv('WORKSPACE_VAULT_REPOSITORY='.$mode);putenv('WORKSPACE_VAULT_ENABLED=1');$blocked=false;try{$m->isolated();}catch(RuntimeException){$blocked=true;}if(!$blocked)throw new RuntimeException('Unsafe mode accepted');}
echo "Vault routing mode checks passed\n";
