<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
/** Internal storage primitive. Not exposed to HTTP. */
final readonly class VaultStorage
{
 private const ROOT='/app/var/private-vault';
 private const KEY='/run/workspace-vault/key-v1';
 public function __construct(private VaultCrypto $crypto){}
 private function key():string
 {
  if(getenv('WORKSPACE_VAULT_ENABLED')!=='1')throw new \RuntimeException('Vault storage disabled');
  if(!is_file(self::KEY)||is_link(self::KEY)||!is_readable(self::KEY)||(fileperms(self::KEY)&0007)!==0)throw new \RuntimeException('Vault key unavailable or permissions unsafe');
  $raw=file_get_contents(self::KEY,false,null,0,128);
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
 public function put(int $owner,string $plain):string
 {
  $key=$this->key();$id=bin2hex(random_bytes(16));$path=$this->path($id);
  $envelope=$this->crypto->seal($plain,$key,$owner,$id);
  $temp=tempnam(self::ROOT,'.pending-');if($temp===false)throw new \RuntimeException('Vault temporary file failed');
  try{
   if(!chmod($temp,0600)||file_put_contents($temp,$envelope,LOCK_EX)!==strlen($envelope))throw new \RuntimeException('Vault write failed');
   if(!link($temp,$path))throw new \RuntimeException('Vault publish failed');
  }finally{if(is_file($temp))unlink($temp);}
  return $id;
 }
 public function read(int $owner,string $id):string
 {
  $key=$this->key();$path=$this->path($id);
  if(is_link($path)||!is_file($path))throw new \RuntimeException('Vault object unavailable');
  $size=filesize($path);if($size===false||$size>VaultCrypto::MAX_BYTES+32)throw new \RuntimeException('Invalid vault object size');
  $data=file_get_contents($path,false,null,0,VaultCrypto::MAX_BYTES+33);
  if($data===false)throw new \RuntimeException('Vault read failed');
  return $this->crypto->open($data,$key,$owner,$id);
 }
}
