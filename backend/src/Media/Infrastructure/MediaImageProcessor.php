<?php
declare(strict_types=1);
namespace App\Media\Infrastructure;

final class MediaImageProcessor
{
 public function process(string $source,string $mime,string $path,string $thumb): array
 {
  $info=@getimagesize($source);
  if ($info===false||($info['mime']??null)!==$mime||$info[0]<1||$info[1]<1||$info[0]>5000||$info[1]>5000||$info[0]*$info[1]>8000000) { throw new \InvalidArgumentException('Invalid image or image dimensions too large'); }
  [$width,$height]=$info;
  $image=match($mime) {'image/jpeg'=>@imagecreatefromjpeg($source),'image/png'=>@imagecreatefrompng($source),'image/webp'=>@imagecreatefromwebp($source)};
  if ($image===false) { throw new \InvalidArgumentException('Image decode failed'); }
  try {
   imagealphablending($image,false); imagesavealpha($image,true);
   $ok=match($mime) {'image/jpeg'=>imagejpeg($image,$path,88),'image/png'=>imagepng($image,$path,6),'image/webp'=>imagewebp($image,$path,88)};
   if (!$ok) { throw new \RuntimeException('Image write failed'); }
   $ratio=min(1,480/max($width,$height)); $w=max(1,(int)round($width*$ratio)); $h=max(1,(int)round($height*$ratio));
   $small=imagecreatetruecolor($w,$h);
   try { imagealphablending($small,false); imagesavealpha($small,true); imagecopyresampled($small,$image,0,0,0,0,$w,$h,$width,$height); if (!imagewebp($small,$thumb,82)) { throw new \RuntimeException('Thumbnail write failed'); } }
   finally { imagedestroy($small); }
  } finally { imagedestroy($image); }
  if (!is_file($path)||filesize($path)===0||!is_file($thumb)||filesize($thumb)===0) { throw new \RuntimeException('Image output unavailable'); }
  return [$width,$height];
 }
}
