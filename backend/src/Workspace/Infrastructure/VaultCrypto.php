<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
/** Bounded authenticated envelope. No HTTP entry point or upload support in 05B. */
final class VaultCrypto
{
 public const MAX_BYTES=10485760;
 private const MAGIC="RAV1";
 public function seal(string $plain,string $key,int $owner,string $objectId):string
 {
  $aad=$this->context($key,$owner,$objectId);
  if(strlen($plain)>self::MAX_BYTES)throw new \InvalidArgumentException('Vault object too large');
  $nonce=random_bytes(12);$tag='';
  $cipher=openssl_encrypt($plain,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$nonce,$tag,$aad,16);
  if($cipher===false||strlen($tag)!==16)throw new \RuntimeException('Vault encryption failed');
  return self::MAGIC.$nonce.$tag.$cipher;
 }
 public function open(string $envelope,string $key,int $owner,string $objectId):string
 {
  $aad=$this->context($key,$owner,$objectId);
  if(strlen($envelope)<32||strlen($envelope)>self::MAX_BYTES+32||substr($envelope,0,4)!==self::MAGIC)throw new \InvalidArgumentException('Invalid vault envelope');
  $plain=openssl_decrypt(substr($envelope,32),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($envelope,4,12),substr($envelope,16,16),$aad);
  if($plain===false)throw new \RuntimeException('Vault authentication failed');
  return $plain;
 }
 private function context(string $key,int $owner,string $id):string
 {
  if(strlen($key)!==32||$owner<1||!preg_match('/^[a-f0-9]{32}$/D',$id))throw new \InvalidArgumentException('Invalid vault context');
  return self::MAGIC.':'.$owner.':'.$id;
 }
}
