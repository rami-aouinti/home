<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
/** Content identification only; not malware scanning or PDF sanitization. */
final class VaultFilePolicy {
 public function inspect(string $bytes):array {
  $size=strlen($bytes);
  if($size<1||$size>VaultCrypto::MAX_BYTES)throw new \InvalidArgumentException('File must be between 1 byte and 10 MiB');
  $mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
  if($mime==='application/pdf'){
   if(!str_starts_with($bytes,'%PDF-')||!preg_match('/%%EOF[\x09\x0a\x0c\x0d\x20]*\z/',substr($bytes,-1024)))throw new \InvalidArgumentException('Invalid PDF framing');
   return ['mime'=>$mime,'size'=>$size,'extension'=>'pdf'];
  }
  if(!in_array($mime,['image/png','image/jpeg'],true))throw new \InvalidArgumentException('Only PDF, PNG and JPEG are supported');
  $image=@getimagesizefromstring($bytes);
  if($image===false||($image['mime']??null)!==$mime||$image[0]<1||$image[1]<1||$image[0]>6000||$image[1]>6000||$image[0]*$image[1]>16000000)throw new \InvalidArgumentException('Invalid or oversized image');
  return ['mime'=>$mime,'size'=>$size,'extension'=>$mime==='image/png'?'png':'jpg'];
 }
}
