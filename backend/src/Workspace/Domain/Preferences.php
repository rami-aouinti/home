<?php
declare(strict_types=1);
namespace App\Workspace\Domain;
final class Preferences
{
 public const WIDGETS=['metrics','mission','favorites','activity','roadmap'];
 public const DEFAULTS=['theme'=>'dark','density'=>'comfortable','timezone'=>'Europe/Berlin','favorites'=>['dashboard','career','portfolio','settings'],'sidebar'=>'expanded','widgets'=>self::WIDGETS,'accent'=>'mint','palette'=>'legacy'];
 public const PALETTES=['legacy','emerald','ocean','violet','amber','graphite','rose','midnight','nordic','cyber','gold','forest','coral','sapphire','cherry','mono','lavender','arctic','mocha'];
 public static function validate(array $body): array
 {
  $theme=$body['theme']??null; $density=$body['density']??null; $zone=$body['timezone']??null; $favorites=$body['favorites']??null;
  if (!in_array($theme,['light','dark'],true)||!in_array($density,['comfortable','compact'],true)||!is_string($zone)||!in_array($zone,\DateTimeZone::listIdentifiers(),true)||!is_array($favorites)||!array_is_list($favorites)||count($favorites)>8) { throw new \InvalidArgumentException('Invalid workspace preferences'); }
  foreach ($favorites as $id) { if (!in_array($id,ModuleCatalog::activeIds(),true)) { throw new \InvalidArgumentException('Unknown or unavailable favorite'); } }
  $sidebar=$body['sidebar']??self::DEFAULTS['sidebar']; $widgets=$body['widgets']??self::WIDGETS; $accent=$body['accent']??'mint'; $palette=$body['palette']??self::DEFAULTS['palette'];
  if (!in_array($palette,self::PALETTES,true)||!in_array($sidebar,['expanded','collapsed'],true)||!in_array($accent,['mint','blue','violet'],true)||!is_array($widgets)||!array_is_list($widgets)||count($widgets)>count(self::WIDGETS)) { throw new \InvalidArgumentException('Invalid desktop preferences'); }
  foreach ($widgets as $widget) { if (!in_array($widget,self::WIDGETS,true)) { throw new \InvalidArgumentException('Unknown widget'); } }
  return ['sidebar'=>$sidebar,'widgets'=>array_values(array_unique($widgets)),'accent'=>$accent,'palette'=>$palette,'theme'=>$theme,'density'=>$density,'timezone'=>$zone,'favorites'=>array_values(array_unique($favorites))];
 }
}
