<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use App\Workspace\Infrastructure\VaultCrypto;
$c=new VaultCrypto();$k=random_bytes(32);$id=str_repeat('a',32);$plain=random_bytes(4096);
$encrypted=$c->seal($plain,$k,1,$id);
if($c->open($encrypted,$k,1,$id)!==$plain||$encrypted===$c->seal($plain,$k,1,$id))throw new RuntimeException('Vault roundtrip or nonce failure');
$v2=$c->seal($plain,$k,1,$id,2);
if(VaultCrypto::version($v2)!==2||$c->open($v2,$k,1,$id,2)!==$plain)throw new RuntimeException('Key version failure');
$badVersion=$v2;$badVersion[7]=chr(1);
$failed=false;try{$c->open($badVersion,$k,1,$id,1);}catch(RuntimeException|InvalidArgumentException){$failed=true;}if(!$failed)throw new RuntimeException('Unauthenticated key version');
$bad=$encrypted;$bad[40]=chr(ord($bad[40])^1);
foreach([[$bad,$k,1,$id],[$encrypted,$k,2,$id],[$encrypted,random_bytes(32),1,$id],[$encrypted,$k,1,str_repeat('b',32)],[substr($encrypted,0,20),$k,1,$id]] as $args){
 $failed=false;try{$c->open(...$args);}catch(RuntimeException|InvalidArgumentException){$failed=true;}if(!$failed)throw new RuntimeException('Vault accepted invalid envelope');
}
echo "Vault crypto assertions passed\n";
