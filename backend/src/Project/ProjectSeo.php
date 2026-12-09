<?php
declare(strict_types=1);
namespace App\Project;

final class ProjectSeo
{
 public const ORIGIN='https://bro-world.tech';
 public static function url(string $locale,string $id): string { return self::ORIGIN.($locale==='en'?'/en':'').'/projects/'.rawurlencode($id); }
 private static function e(string $s): string { return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
 public static function find(array $items,string $id): ?array
 {
  foreach ($items as $p) { if (($p['id']??null)===$id&&($p['visible']??false)===true) return $p; }
  return null;
 }
 public static function page(array $p,string $locale,bool $hasAlternate): string
 {
  $en=$locale==='en'; $other=$en?'de':'en'; $id=$p['id']; $url=self::url($locale,$id);
  $title=trim($p['seo']['title']??'')?:$p['name'].' | Rami Aouinti';
  $description=trim($p['seo']['description']??'')?:$p['summary'];
  $image=self::ORIGIN.'/social/portfolio-'.$locale.'.png';
  $shot=$p['screenshots'][0]['url']??'';
  if (preg_match('~^/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)$~iD',$shot)) $image=self::ORIGIN.$shot;
  $e=self::e(...);
  $alternate='<link rel="alternate" hreflang="'.$locale.'" href="'.$e($url).'">';
  if($hasAlternate) $alternate.='<link rel="alternate" hreflang="'.$other.'" href="'.$e(self::url($other,$id)).'"><link rel="alternate" hreflang="x-default" href="'.$e(self::url('de',$id)).'">';
  $schema=['@context'=>'https://schema.org','@type'=>'SoftwareApplication','name'=>$p['name'],'description'=>$description,'url'=>$url,'inLanguage'=>$locale,'author'=>['@type'=>'Person','name'=>'Rami Aouinti'],'keywords'=>implode(', ',$p['tags']??[])];
  if (!empty($p['repositoryUrl'])) $schema['sameAs']=$p['repositoryUrl'];
  $json=json_encode($schema,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE);
  $html='<!doctype html><html lang="'.$locale.'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.$e($title).'</title><meta name="description" content="'.$e($description).'"><meta name="robots" content="index,follow"><link rel="canonical" href="'.$e($url).'">'.$alternate.'<link rel="icon" href="/favicon.svg"><meta property="og:type" content="website"><meta property="og:site_name" content="Bro World"><meta property="og:locale" content="'.($en?'en_GB':'de_DE').'"><meta property="og:title" content="'.$e($title).'"><meta property="og:description" content="'.$e($description).'"><meta property="og:url" content="'.$e($url).'"><meta property="og:image" content="'.$e($image).'"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="'.$e($title).'"><meta name="twitter:description" content="'.$e($description).'"><meta name="twitter:image" content="'.$e($image).'"><script type="application/ld+json">'.$json.'</script><link rel="stylesheet" href="/project-client.css"></head><body><div id="root"><main class="portfolio-pro project-page"><a href="'.($en?'/en':'/').'#projects">'.($en?'All projects':'Alle Projekte').'</a><section class="card"><h1>'.$e($p['name']).'</h1><p>'.$e($p['summary']).'</p><h2>'.($en?'Technologies':'Technologien').'</h2><ul>';
  foreach ($p['tags']??[] as $tag) $html.='<li>'.$e($tag).'</li>';
  $html.='</ul></section>';
  foreach (['features'=>$en?'Key features':'Funktionen','architecture'=>$en?'Architecture':'Architektur','caseStudy'=>$en?'Case study':'Fallstudie'] as $key=>$heading) {
   $items=array_filter($p[$key]??[]);if(!$items)continue;
   $html.='<section class="card"><h2>'.$heading.'</h2>';
   foreach($items as $k=>$item){if(is_array($item)){$html.='<h3>'.$e($item['name']).'</h3><p>'.$e($item['stack']).'</p><p>'.$e($item['description']).'</p>';}else{$html.='<p>'.$e($item).'</p>';}}
   $html.='</section>';
  }
  return $html.'</main></div><script type="module" src="/project-client.js"></script></body></html>';
 }
 public static function sitemap(array $de,array $en): string
 {
  $urls=['de'=>[''=>self::ORIGIN.'/'],'en'=>[''=>self::ORIGIN.'/en']];
  foreach(['de'=>$de,'en'=>$en] as $locale=>$items)foreach($items as $p)if(($p['visible']??false)===true&&preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$p['id']??''))$urls[$locale][$p['id']]=self::url($locale,$p['id']);
  $xml='<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';
  foreach($urls as $locale=>$items)foreach($items as $id=>$url){$xml.='<url><loc>'.self::e($url).'</loc>';foreach(['de','en'] as $l)if(isset($urls[$l][$id]))$xml.='<xhtml:link rel="alternate" hreflang="'.$l.'" href="'.self::e($urls[$l][$id]).'"/>';if(isset($urls['de'][$id],$urls['en'][$id]))$xml.='<xhtml:link rel="alternate" hreflang="x-default" href="'.self::e($urls['de'][$id]).'"/>';$xml.='</url>';}
  return $xml.'</urlset>';
 }
}
