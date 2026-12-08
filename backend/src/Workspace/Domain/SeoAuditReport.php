<?php
declare(strict_types=1);
namespace App\Workspace\Domain;
final class SeoAuditReport
{
 public const LABELS=['de · HTTP','de · language','de · canonical','de · title and description','de · hreflang','de · prerender','de · H1','de · structured profile','de · social image','en · HTTP','en · language','en · canonical','en · title and description','en · hreflang','en · prerender','en · H1','en · structured profile','en · social image','/admin · private headers','/workspace · private headers','/robots.txt','/sitemap.xml','/googleadd34599172d494b.html','/social/portfolio-de.png','/social/portfolio-en.png'];
 public static function validate(array $body): array
 {
  $checks=$body['checks']??null;
  if (!is_array($checks)||!array_is_list($checks)||count($checks)!==count(self::LABELS)) {throw new \InvalidArgumentException('Incomplete audit');}
  $indexed=[];
  foreach ($checks as $check) {
   if (!is_array($check)||!is_string($check['label']??null)||!in_array($check['label'],self::LABELS,true)||isset($indexed[$check['label']])||!is_bool($check['ok']??null)||!is_string($check['detail']??null)||strlen($check['detail'])>512||!preg_match('//u',$check['detail'])) {throw new \InvalidArgumentException('Invalid audit check');}
   $indexed[$check['label']]=['label'=>$check['label'],'ok'=>$check['ok'],'detail'=>$check['detail']];
  }
  return array_map(static fn(string $label):array=>$indexed[$label],self::LABELS);
 }
}
