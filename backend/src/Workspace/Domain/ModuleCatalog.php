<?php
declare(strict_types=1);
namespace App\Workspace\Domain;
final class ModuleCatalog
{
 public const MODULES=[
  ['id'=>'dashboard','title'=>'Mission Control','description'=>'Your private daily overview','state'=>'active'],
  ['id'=>'career','title'=>'Career Hub','description'=>'Existing recruiter CRM and applications','state'=>'active'],
  ['id'=>'portfolio','title'=>'Portfolio Studio','description'=>'Manage published professional content','state'=>'active'],
  ['id'=>'settings','title'=>'Control Center','description'=>'Workspace preferences and notifications','state'=>'active'],
  ['id'=>'tasks','title'=>'Tasks & Projects','description'=>'Projects, priorities and deadlines','state'=>'active'],
  ['id'=>'calendar','title'=>'Calendar','description'=>'Appointments and reminders','state'=>'active'],
  ['id'=>'seo','title'=>'SEO & Analytics','description'=>'Public site audits and Google reporting integrations','state'=>'active'],
  ['id'=>'documents','title'=>'Document Vault','description'=>'Private document inventory and secure storage readiness','state'=>'active'],
  ['id'=>'knowledge','title'=>'Knowledge Studio','description'=>'Notes and technical documentation','state'=>'planned'],
  ['id'=>'finance','title'=>'Finance','description'=>'Personal budget and expenses','state'=>'planned'],
  ['id'=>'developer','title'=>'Developer Hub','description'=>'Repositories and deployments','state'=>'planned'],
  ['id'=>'mail','title'=>'Mail Center','description'=>'Communication and external integrations','state'=>'planned'],
  ['id'=>'assistant','title'=>'AI Assistant','description'=>'Optional configured assistant','state'=>'planned'],
  ['id'=>'automation','title'=>'Automation','description'=>'Rules and workflows','state'=>'planned']
 ];
 public static function activeIds(): array { return array_column(array_filter(self::MODULES,static fn(array $m): bool=>$m['state']==='active'),'id'); }
}
