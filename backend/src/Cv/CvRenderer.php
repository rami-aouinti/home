<?php
declare(strict_types=1);
namespace App\Cv;
use Dompdf\Dompdf;
use Dompdf\Options;
final class CvRenderer
{
 public function render(array $data,string $locale,string $template,?string $portrait=null): string
 {
  $e=static fn(string $s): string => htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
  $en=$locale==='en'; $premium=$template==='premium'; $p=$data['profile'];
  $color=$premium?'#155b62':'#222222';
  $html='<!doctype html><html lang="'.$locale.'"><head><meta charset="UTF-8"><style>@page{margin:38pt 40pt}body{font-family:DejaVu Sans,sans-serif;font-size:9.5pt;line-height:1.45;color:#26323a}h1{font-size:27pt;margin:0;color:'.$color.'}h2{font-size:13pt;color:'.$color.';border-bottom:1px solid #cccccc;padding-bottom:4pt;margin:16pt 0 8pt;page-break-after:avoid}h3{font-size:10.5pt;margin:9pt 0 2pt;page-break-after:avoid}p{margin:3pt 0 7pt}ul{margin:3pt 0 8pt;padding-left:17pt}li{margin:2pt 0}.meta{color:#555;font-size:9pt}.headline{font-size:14pt;font-weight:bold}.portrait{float:right;width:80pt;height:auto;margin-left:12pt}.header{padding-bottom:10pt;border-bottom:2px solid '.$color.'}</style></head><body>';
  $html.='<div class="header">';
  if ($premium&&$portrait!==null) { $html.='<img class="portrait" src="'.$e($portrait).'" alt="">'; }
  $html.='<h1>'.$e($p['name']).'</h1><p class="headline">'.$e($p['headline']).'</p><p class="meta">'.$e(implode(' | ',array_filter([$p['contact']['email']??'',$p['contact']['phone']??'']))).'</p><p class="meta">'.$e($p['githubUrl']).'</p><p>'.$e($p['summary']).'</p></div>';
  foreach (['experience'=>$en?'Professional experience':'Berufserfahrung','education'=>$en?'Education':'Ausbildung','certifications'=>$en?'Certifications':'Zertifizierungen'] as $group=>$label) {
   $items=$data['career'][$group]??[]; if ($items===[]) { continue; }
   $html.='<h2>'.$label.'</h2>';
   foreach ($items as $item) {
    $html.='<h3>'.$e($item['title']).'</h3><p class="meta">'.$e($item['organization']).($item['period']!==''?' | '.$e($item['period']):'').'</p>';
    if ($item['description']!==[]) { $html.='<ul>'; foreach ($item['description'] as $line) { $html.='<li>'.$e($line).'</li>'; } $html.='</ul>'; }
   }
  }
  $html.='<h2>'.($en?'Technical skills':'Technische Kenntnisse').'</h2>';
  foreach ($data['technology']['categories']??[] as $category) {
   $names=array_column($category['technologies'],'name'); if ($names===[]) { continue; }
   $html.='<p><strong>'.$e($category['name']).':</strong> '.$e(implode(', ',$names)).'</p>';
  }
  $html.='</body></html>';
  $options=new Options(); $options->set('isRemoteEnabled',false); $options->set('isPhpEnabled',false); $options->set('isJavascriptEnabled',false); $options->set('allowedProtocols',['data://'=>['rules'=>[]]]);
  $pdf=new Dompdf($options); $pdf->setPaper('A4','portrait'); $pdf->loadHtml($html,'UTF-8'); $pdf->render(); return $pdf->output();
 }
}
