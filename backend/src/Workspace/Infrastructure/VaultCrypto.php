<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
/** Bounded authenticated envelope. No HTTP entry point or upload support in 05B. */
final class VaultCrypto
{
 public const MAX_BYTES=10485760;
 private const MAGIC="RAV2";
 public const HEADER_BYTES=36;
 public function seal(string $plain,string $key,int $owner,string $objectId,int $version=1):string
 {
  $aad=$this->context($key,$owner,$objectId,$version);
  if(strlen($plain)>self::MAX_BYTES)throw new \InvalidArgumentException('Vault object too large');
  $nonce=random_bytes(12);$tag='';
  $cipher=openssl_encrypt($plain,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$nonce,$tag,$aad,16);
  if($cipher===false||strlen($tag)!==16)throw new \RuntimeException('Vault encryption failed');
  return self::MAGIC.pack('N',$version).$nonce.$tag.$cipher;
 }
 public function open(string $envelope,string $key,int $owner,string $objectId):string
 {
  $aad=$this->context($key,$owner,$objectId);
  if(self::version($envelope)!==$version)throw new \InvalidArgumentException('Invalid vault envelope');
  $plain=openssl_decrypt(substr($envelope,self::HEADER_BYTES),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($envelope,8,12),substr($envelope,20,16),$aad);
  if($plain===false)throw new \RuntimeException('Vault authentication failed');
  return $plain;
 }
 public static function version(string $envelope):int
 {
  if(strlen($envelope)<self::HEADER_BYTES||strlen($envelope)>self::MAX_BYTES+self::HEADER_BYTES||substr($envelope,0,4)!==self::MAGIC)throw new \InvalidArgumentException('Invalid vault envelope');
  $version=unpack('Nversion',substr($envelope,4,4))['version'];if($version<1||$version>9999)throw new \InvalidArgumentException('Invalid key version');return $version;
 }
 private function context(string $key,int $owner,string $id,int $version):string
 {
  if($version<1||$version>9999||strlen($key)!==32||$owner<1||!preg_match('/^[a-f0-9]{32}$/D',$id))throw new \InvalidArgumentException('Invalid vault context');
  return self::MAGIC.':'.$version.':'.$owner.':'.$id;
 }
}
