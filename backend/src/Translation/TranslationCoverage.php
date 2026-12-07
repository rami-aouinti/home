<?php
declare(strict_types=1);
namespace App\Translation;
use App\Profile\ProfileEditor;
use App\Career\CareerStore;
use App\Technology\TechnologyStore;
use App\Project\ProjectStore;
final readonly class TranslationCoverage
{
 public function __construct(private ProfileEditor $profiles,private CareerStore $career,private TechnologyStore $technology,private ProjectStore $project,private TranslationStore $translations) {}
 public function report(): array
 {
  $maps=[];
  foreach (['de','en'] as $locale) {
   $map=[];
   $profile=$this->profiles->draft($locale)['profile']??[];
   foreach (['name','headline','summary'] as $key) { $map['profile.'.$key]=$this->present($profile[$key]??null); }
   $career=$this->career->read($locale,true)['career']??[];
   foreach (['experience','education','certifications'] as $group) {
    foreach ($career[$group]??[] as $item) {
     $prefix='career.'.$group.'.'.$item['id'];
     foreach (['organization','title'] as $key) { $map[$prefix.'.'.$key]=$this->present($item[$key]??null); }
     foreach ($item['description']??[] as $i=>$line) { $map[$prefix.'.description.'.$i]=$this->present($line); }
    }
   }
   $tech=$this->technology->read($locale,true)['technology']??[];
   foreach ($tech['categories']??[] as $category) {
    $map['technology.'.$category['id'].'.name']=$this->present($category['name']??null);
    foreach ($category['technologies']??[] as $item) { $map['technology.'.$category['id'].'.'.$item['id'].'.name']=$this->present($item['name']??null); }
   }
   $projects=$this->project->read($locale,true)['project']??[];
   foreach ($projects['items']??[] as $item) {
    $prefix='project.'.$item['id'];
    foreach (['name','summary'] as $key) { $map[$prefix.'.'.$key]=$this->present($item[$key]??null); }
    foreach (['challenge','approach','outcome'] as $key) { $map[$prefix.'.caseStudy.'.$key]=$this->present($item['caseStudy'][$key]??null); }
   }
   foreach ($this->translations->read($locale,true)['translation']['labels']??[] as $item) { $map['ui.'.$item['key']]=$this->present($item['value']); }
   $maps[$locale]=$map;
  }
  $keys=array_values(array_unique(array_merge(array_keys($maps['de']),array_keys($maps['en'])))); sort($keys);
  $modules=[]; $missing=[];
  foreach ($keys as $key) {
   $module=explode('.',$key,2)[0];
   $modules[$module]??=['total'=>0,'de'=>0,'en'=>0,'complete'=>0];
   $modules[$module]['total']++;
   $de=$maps['de'][$key]??false; $en=$maps['en'][$key]??false;
   $modules[$module]['de']+=(int)$de; $modules[$module]['en']+=(int)$en; $modules[$module]['complete']+=(int)($de&&$en);
   if (!$de||!$en) { $missing[]=['key'=>$key,'missingLocales'=>array_values(array_filter(['de','en'],static fn(string $locale): bool => !($maps[$locale][$key]??false)))]; }
  }
  foreach ($modules as &$module) { $module['coveragePercent']=(int)round(100*$module['complete']/$module['total']); } unset($module);
  return ['basis'=>'draft','total'=>count($keys),'complete'=>count($keys)-count($missing),'missing'=>$missing,'modules'=>$modules];
 }
 private function present(mixed $value): bool { return is_string($value)&&trim($value)!==''; }
}
