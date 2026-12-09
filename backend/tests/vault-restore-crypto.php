<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use App\Workspace\Infrastructure\{VaultStorage,VaultCrypto,VaultFilePolicy};
if(PHP_SAPI!=='cli'||getenv('VAULT_RESTORE_TEST')!=='disposable')throw new RuntimeException('Disposable test only');
$root='/app/var/private-vault';$keys='/run/workspace-vault';
if(!is_dir($root)||!is_dir($keys))throw new RuntimeException('Missing test mounts');
foreach([$root,$keys] as $dir)if(count(scandir($dir))!==2)throw new RuntimeException('Test mounts must be empty');
chmod($root,0700);chmod($keys,0700);
$key=$keys.'/key-v1';$id=bin2hex(random_bytes(16));$path=$root.'/'.$id.'.enc';
$plain="%PDF-1.4\nSynthetic vault restore fixture\n%%EOF\n";
$policy=new VaultFilePolicy();$meta=$policy->inspect($plain);
if($meta['mime']!=='application/pdf')throw new RuntimeException('Fixture MIME mismatch');
$storage=new VaultStorage(new VaultCrypto());
function reject(callable $fn):void {
 $blocked=false;try{$fn();}catch(RuntimeException|InvalidArgumentException){$blocked=true;}
 if(!$blocked)throw new RuntimeException('Unexpected successful access');
}
try{
 file_put_contents($key,base64_encode(random_bytes(32)));chmod($key,0600);
 putenv('WORKSPACE_VAULT_ENABLED=1');
 $storage->putReserved(1,$id,$plain,1);
 if($storage->read(1,$id,1)!==$plain)throw new RuntimeException('Round trip failed');
 reject(fn()=>$storage->read(2,$id,1));
 reject(fn()=>$storage->read(1,$id,2));
 // Copy only ciphertext as a backup, keep key material separate.
 $backup=file_get_contents($path);$escrow=file_get_contents($key);
 if($backup===false||$escrow===false||str_contains($backup,$plain))throw new RuntimeException('Invalid fixture backup');
 unlink($path);unlink($key);
 putenv('WORKSPACE_VAULT_ENABLED=0');putenv('WORKSPACE_VAULT_OFFLINE_RECOVERY=1');
 file_put_contents($path,$backup);chmod($path,0600);clearstatcache();
 reject(fn()=>$storage->readForRecovery(1,$id,1));
 file_put_contents($key,base64_encode(random_bytes(32)));chmod($key,0600);clearstatcache();
 reject(fn()=>$storage->readForRecovery(1,$id,1));
 file_put_contents($key,$escrow);chmod($key,0600);clearstatcache();
 if($storage->readForRecovery(1,$id,1)!==$plain)throw new RuntimeException('Restore failed');
 reject(fn()=>$storage->read(1,$id,1));
 $damaged=$backup;$damaged[40]=chr(ord($damaged[40])^1);
 file_put_contents($path,$damaged);clearstatcache();
 reject(fn()=>$storage->readForRecovery(1,$id,1));
 file_put_contents($path,$backup);clearstatcache();
 putenv('WORKSPACE_VAULT_OFFLINE_RECOVERY=0');
 reject(fn()=>$storage->readForRecovery(1,$id,1));
 echo "Disposable encrypted storage restore assertions passed\n";
}finally{
 if(is_file($path))unlink($path);
 if(is_file($key))unlink($key);
}
