<?php
declare(strict_types=1);
namespace App\Project;
final class ProjectValidator
{
 private function text(mixed $value,int $max,bool $required=false): string
 {
  if (!is_string($value)||strlen($value)>$max||($required&&trim($value)==='')) { throw new \InvalidArgumentException('Invalid text field'); }
  return trim($value);
 }
 private function list(mixed $value,int $max): array
 {
  if (!is_array($value)||!array_is_list($value)||count($value)>$max) { throw new \InvalidArgumentException('Invalid collection'); }
  return $value;
 }
 private function flag(mixed $value): bool
 {
  if (!is_bool($value)) { throw new \InvalidArgumentException('Invalid boolean'); } return $value;
 }
 private function url(mixed $value,bool $repo=false): string
 {
  $url=$this->text($value,500);
  if ($url==='') { return ''; }
  if ($repo) {
   if (!preg_match('~^https://github\.com/[A-Za-z0-9-]+/[A-Za-z0-9_.-]+/?$~D',$url)) { throw new \InvalidArgumentException('Invalid GitHub repository URL'); }
  } else {
   $parts=parse_url($url);
   if (!filter_var($url,FILTER_VALIDATE_URL)||$parts===false||($parts['scheme']??'')!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])) { throw new \InvalidArgumentException('Demo must be an HTTPS URL'); }
  }
  return $url;
 }
 public function normalize(array $data): array
 {
  $items=$this->list($data['items']??null,50); $result=[]; $ids=[];
  foreach ($items as $item) {
   if (!is_array($item)) { throw new \InvalidArgumentException('Invalid project'); }
   $id=$item['id']??null;
   if (!is_string($id)||!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$id)||isset($ids[$id])) { throw new \InvalidArgumentException('Invalid or duplicate project ID'); }
   $ids[$id]=true;
   $tags=[]; foreach ($this->list($item['tags']??null,40) as $tag) { $tags[]=$this->text($tag,80,true); }
   $screenshots=[];
   foreach ($this->list($item['screenshots']??null,20) as $shot) {
    if (!is_array($shot)) { throw new \InvalidArgumentException('Invalid screenshot'); }
    $path=$this->text($shot['url']??null,255,true);
    if (!preg_match('~^/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:png|jpe?g|webp)$~iD',$path)) { throw new \InvalidArgumentException('Screenshot must be a local raster image'); }
    $screenshots[]=['url'=>$path,'alt'=>$this->text($shot['alt']??null,250,true)];
   }
   $case=$item['caseStudy']??null;
   if (!is_array($case)) { throw new \InvalidArgumentException('Invalid case study'); }
   $architecture=[]; $nodeIds=[];
   foreach ($this->list($item['architecture']??null,40) as $node) {
    if (!is_array($node)) { throw new \InvalidArgumentException('Invalid architecture node'); }
    $nodeId=$node['id']??('node-'.(count($architecture)+1));
    if (!is_string($nodeId)||!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$nodeId)||isset($nodeIds[$nodeId])) { throw new \InvalidArgumentException('Invalid or duplicate architecture ID'); }
    $nodeIds[$nodeId]=true;
    $position=[];
    if (isset($node['x'])||isset($node['y'])) {
     foreach (['x','y'] as $axis) { $coordinate=$node[$axis]??null; if ((!is_int($coordinate)&&!is_float($coordinate))||!is_finite((float)$coordinate)||$coordinate<0||$coordinate>10000) { throw new \InvalidArgumentException('Invalid diagram position'); } $position[$axis]=$coordinate; }
    }
    $architecture[]=$position+['id'=>$nodeId,'name'=>$this->text($node['name']??null,100,true),'stack'=>$this->text($node['stack']??null,200),'description'=>$this->text($node['description']??null,2000)];
   }
   $features=[]; foreach ($this->list($item['features']??[],30) as $feature) { $features[]=$this->text($feature,500,true); }
   $connections=[]; $pairs=[];
   foreach ($this->list($item['connections']??[],120) as $edge) {
    if (!is_array($edge)) { throw new \InvalidArgumentException('Invalid connection'); }
    $from=$edge['from']??null; $to=$edge['to']??null;
    if (!is_string($from)||!is_string($to)||$from===$to||!isset($nodeIds[$from],$nodeIds[$to])||isset($pairs[$from.'|'.$to])) { throw new \InvalidArgumentException('Invalid or duplicate connection endpoints'); }
    $pairs[$from.'|'.$to]=true;
    $kind=$edge['kind']??'other'; if (!in_array($kind,['rest','grpc','event','database','other'],true)) { throw new \InvalidArgumentException('Invalid connection type'); }
    $connections[]=['kind'=>$kind,'from'=>$from,'to'=>$to,'label'=>$this->text($edge['label']??'',150)];
   }
   $seo=$item['seo']??[]; if (!is_array($seo)) { throw new \InvalidArgumentException('Invalid SEO metadata'); }
   $result[]=['id'=>$id,'features'=>$features,'connections'=>$connections,'seo'=>['title'=>$this->text($seo['title']??'',150),'description'=>$this->text($seo['description']??'',320)],'name'=>$this->text($item['name']??null,150,true),'summary'=>$this->text($item['summary']??null,3000,true),'repositoryUrl'=>$this->url($item['repositoryUrl']??null,true),'demoUrl'=>$this->url($item['demoUrl']??null),'tags'=>array_values(array_unique($tags)),'screenshots'=>$screenshots,'caseStudy'=>['challenge'=>$this->text($case['challenge']??null,8000),'approach'=>$this->text($case['approach']??null,8000),'outcome'=>$this->text($case['outcome']??null,8000)],'architecture'=>$architecture,'featured'=>$this->flag($item['featured']??null),'visible'=>$this->flag($item['visible']??null)];
  }
  return ['items'=>$result];
 }
}
