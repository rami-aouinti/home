<?php
declare(strict_types=1);
foreach(['VaultCrypto','VaultScanResult','VaultMalwareScanner'] as $class)require __DIR__.'/../src/'.$class.'.php';
use App\Workspace\Infrastructure\VaultMalwareScanner;
putenv('WORKSPACE_VAULT_SCAN_ENABLED=1');
$scanner=new VaultMalwareScanner();
foreach([1024,1048576,10485760] as $size){
 $bytes=str_repeat('A',$size);$start=hrtime(true);
 $result=$scanner->scan($bytes);$elapsed=(hrtime(true)-$start)/1e9;
 echo json_encode(['bytes'=>$size,'seconds'=>round($elapsed,3),'verdict'=>$result,'phpPeakBytes'=>memory_get_peak_usage(true)],JSON_THROW_ON_ERROR)."\n";
 if($result!=='cleared')exit(1);
 unset($bytes);
}
putenv('WORKSPACE_VAULT_SCAN_ENABLED=0');
if($scanner->scan('test')!=='error')exit(1);
