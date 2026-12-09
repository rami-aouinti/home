<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
/** Internal storage primitive. Not exposed to HTTP. */
final readonly class VaultStorage
{
 private const ROOT='/app/var/private-vault';
 private const KEY_ROOT='/run/workspace-vault';
 public function __construct(private VaultCrypto $crypto){}
 private function key(int $version,bool $recovery=false):string
 {
  if(getenv('WORKSPACE_VAULT_ENABLED')!=='1'&&!($recovery&&PHP_SAPI==='cli'&&getenv('WORKSPACE_VAULT_OFFLINE_RECOVERY')==='1'))throw new \RuntimeException('Vault storage disabled');
  if($version<1||$version>9999)throw new \InvalidArgumentException('Invalid key version');
  $path=self::KEY_ROOT.'/key-v'.$version;
  if(!is_file($path)||is_link($path)||!is_readable($path)||(fileperms($path)&0037)!==0)throw new \RuntimeException('Vault key unavailable or permissions unsafe');
  $raw=file_get_contents($path,false,null,0,128);
  $key=$raw===false?false:base64_decode(trim($raw),true);
  if($key===false||strlen($key)!==32)throw new \RuntimeException('Invalid vault key');
  return $key;
 }
 private function path(string $id):string
 {
  if(!preg_match('/^[a-f0-9]{32}$/D',$id))throw new \InvalidArgumentException('Invalid object ID');
  if(realpath(self::ROOT)!==self::ROOT||!is_dir(self::ROOT)||!is_writable(self::ROOT)||(fileperms(self::ROOT)&0077)!==0)throw new \RuntimeException('Vault directory unavailable or permissions unsafe');
  return self::ROOT.'/'.$id.'.enc';
 }
 public function activeVersion():int
 {
  $raw=getenv('WORKSPACE_VAULT_KEY_VERSION')?:'1';if(!preg_match('/^[1-9][0-9]{0,3}$/D',$raw))throw new \RuntimeException('Invalid active key version');$version=(int)$raw;$this->key($version);return $version;
 }
 public function putReserved(int $owner,string $id,string $plain,int $version):void
 {
  $key=$this->key($version);$path=$this->path($id);
  $envelope=$this->crypto->seal($plain,$key,$owner,$id,$version);
  $temp=tempnam(self::ROOT,'.pending-');if($temp===false)throw new \RuntimeException('Vault temporary file failed');
  try{
   if(!chmod($temp,0600)||file_put_contents($temp,$envelope,LOCK_EX)!==strlen($envelope))throw new \RuntimeException('Vault write failed');
   if(!link($temp,$path))throw new \RuntimeException('Vault publish failed');
  }finally{if(is_file($temp))unlink($temp);}
 }
 public function read(int $owner,string $id,int $expectedVersion):string{return $this->readObject($owner,$id,$expectedVersion,false);}
 public function readForRecovery(int $owner,string $id,int $expectedVersion):string{
  if(PHP_SAPI!=='cli'||getenv('WORKSPACE_VAULT_OFFLINE_RECOVERY')!=='1'||getenv('WORKSPACE_VAULT_ENABLED')==='1')throw new \RuntimeException('Offline recovery disabled');
  return $this->readObject($owner,$id,$expectedVersion,true);
 }
 private function readObject(int $owner,string $id,int $expectedVersion,bool $recovery):string
 {
  $path=$this->path($id);
  if(is_link($path)||!is_file($path))throw new \RuntimeException('Vault object unavailable');
  $size=filesize($path);if($size===false||$size>VaultCrypto::MAX_BYTES+VaultCrypto::HEADER_BYTES)throw new \RuntimeException('Invalid vault object size');
  $data=file_get_contents($path,false,null,0,VaultCrypto::MAX_BYTES+VaultCrypto::HEADER_BYTES+1);
  if($data===false)throw new \RuntimeException('Vault read failed');
  $version=VaultCrypto::version($data);if($version!==$expectedVersion)throw new \RuntimeException('Vault key version mismatch');return $this->crypto->open($data,$this->key($version,$recovery),$owner,$id,$version);
 }
}
