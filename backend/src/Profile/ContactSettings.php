<?php
declare(strict_types=1);
namespace App\Profile;
final class ContactSettings
{
 public const DEFAULTS=['email'=>'','phone'=>'','showEmail'=>false,'showPhone'=>false,'linkedinUrl'=>'','websiteUrl'=>'','availability'=>'unspecified','workModes'=>[]];
 public static function errors(mixed $value): array
 {
  if (!is_array($value)) { return ['contact'=>'Contact settings required']; }
  $errors=[];
  foreach (['email'=>254,'phone'=>32,'linkedinUrl'=>255,'websiteUrl'=>255] as $k=>$max) {
   if (!is_string($value[$k]??null)||strlen($value[$k])>$max) { $errors['contact.'.$k]='Invalid value'; }
  }
  if (!isset($errors['contact.email'])&&$value['email']!==''&&!filter_var($value['email'],FILTER_VALIDATE_EMAIL)) { $errors['contact.email']='Invalid email'; }
  if (!isset($errors['contact.phone'])&&$value['phone']!==''&&!preg_match('/^\+[1-9][0-9]{6,14}$/D',$value['phone'])) { $errors['contact.phone']='Use international format, e.g. +49123456789'; }
  foreach (['showEmail','showPhone'] as $k) { if (!is_bool($value[$k]??null)) { $errors['contact.'.$k]='Boolean required'; } }
  foreach (['linkedinUrl','websiteUrl'] as $k) {
   if (isset($errors['contact.'.$k])||$value[$k]==='') { continue; }
   $p=parse_url($value[$k]);
   if (!filter_var($value[$k],FILTER_VALIDATE_URL)||!is_array($p)||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])) { $errors['contact.'.$k]='Use an HTTPS URL'; }
   elseif ($k==='linkedinUrl'&&(!in_array(strtolower($p['host']),['linkedin.com','www.linkedin.com'],true)||!preg_match('~^/in/[A-Za-z0-9_-]+/?$~D',$p['path']??''))) { $errors['contact.'.$k]='Use a LinkedIn profile URL'; }
  }
  if (!in_array($value['availability']??null,['unspecified','available','open','unavailable'],true)) { $errors['contact.availability']='Invalid availability'; }
  $modes=$value['workModes']??null;
  if (!is_array($modes)||!array_is_list($modes)||count($modes)>3) { $errors['contact.workModes']='Invalid work modes'; }
  else { foreach ($modes as $mode) { if (!in_array($mode,['remote','hybrid','onsite'],true)) { $errors['contact.workModes']='Invalid work mode'; } } }
  return $errors;
 }
 public static function normalize(array $value): array
 {
  $v=array_intersect_key($value,self::DEFAULTS)+self::DEFAULTS;
  $v['showEmail']=(bool)$v['showEmail']; $v['showPhone']=(bool)$v['showPhone'];
  $v['workModes']=array_values(array_unique($v['workModes']));
  return $v;
 }
 public static function publicView(array $value): array
 {
  $v=self::normalize($value);
  if (!$v['showEmail']) { $v['email']=''; }
  if (!$v['showPhone']) { $v['phone']=''; }
  return $v;
 }
}
