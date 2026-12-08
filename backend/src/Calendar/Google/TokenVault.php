<?php
declare(strict_types=1);
namespace App\Calendar\Google;
final readonly class TokenVault
{
 public function __construct(private GoogleConfig $config) {}
 public function seal(int $owner,string $purpose,string $value): string {
  $nonce=random_bytes(12);$tag='';
  $cipher=openssl_encrypt($value,'aes-256-gcm',$this->config->key(),OPENSSL_RAW_DATA,$nonce,$tag,$this->aad($owner,$purpose),16);
  if ($cipher===false||strlen($tag)!==16) {throw new \RuntimeException('Encryption failed');}
  return base64_encode("\x01".$nonce.$tag.$cipher);
 }
 public function open(int $owner,string $purpose,string $sealed): string {
  $raw=base64_decode($sealed,true);
  if ($raw===false||strlen($raw)<29||$raw[0]!=="\x01") {throw new \RuntimeException('Invalid token envelope');}
  $plain=openssl_decrypt(substr($raw,29),'aes-256-gcm',$this->config->key(),OPENSSL_RAW_DATA,substr($raw,1,12),substr($raw,13,16),$this->aad($owner,$purpose));
  if ($plain===false) {throw new \RuntimeException('Token authentication failed');}return $plain;
 }
 private function aad(int $owner,string $purpose): string {
  if ($owner<1||!in_array($purpose,['access','refresh','pkce'],true)) {throw new \InvalidArgumentException('Invalid vault context');}
  return 'workspace:google:v1:'.$owner.':'.$purpose;
 }
}
