<?php
declare(strict_types=1);
namespace App\Workspace\Domain;
final class Preferences
{
 public const DEFAULTS=['theme'=>'dark','density'=>'comfortable','timezone'=>'Europe/Berlin','favorites'=>['dashboard','career','portfolio','settings']];
 public static function validate(array $body): array
 {
  $theme=$body['theme']??null; $density=$body['density']??null; $zone=$body['timezone']??null; $favorites=$body['favorites']??null;
  if (!in_array($theme,['light','dark'],true)||!in_array($density,['comfortable','compact'],true)||!is_string($zone)||!in_array($zone,\DateTimeZone::listIdentifiers(),true)||!is_array($favorites)||!array_is_list($favorites)||count($favorites)>8) { throw new \InvalidArgumentException('Invalid workspace preferences'); }
  foreach ($favorites as $id) { if (!in_array($id,ModuleCatalog::activeIds(),true)) { throw new \InvalidArgumentException('Unknown or unavailable favorite'); } }
  return ['theme'=>$theme,'density'=>$density,'timezone'=>$zone,'favorites'=>array_values(array_unique($favorites))];
 }
}
