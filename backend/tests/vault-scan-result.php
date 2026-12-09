<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use App\Workspace\Infrastructure\{VaultScanResult,VaultMalwareScanner};
foreach([[0,"stdin: OK\n",'cleared'],[0,"stream: OK\n",'cleared'],[1,"stream: Test FOUND\n",'infected'],[2,"stream: OK\n",'error'],[0,'','error'],[0,"stream: OK\nWARNING: skipped",'error'],[0,"stream: OK\nLIMIT EXCEEDED",'error']] as [$code,$output,$expected])if(VaultScanResult::classify($code,$output)!==$expected)throw new RuntimeException('Scan verdict mismatch');
putenv('WORKSPACE_VAULT_SCAN_ENABLED=0');
if((new VaultMalwareScanner())->scan('test')!=='error')throw new RuntimeException('Disabled scanner failed open');
echo "Vault scanner fail-closed assertions passed\n";
