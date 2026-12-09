<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Provisioning diagnostics only. Existing vault repositories remain on the default connection. */
final readonly class VaultDatabaseBoundary {
 public function __construct(#[Autowire(service:'doctrine.dbal.vault_connection')] private Connection $vault){}
 public function inspect():array {
  if(getenv('WORKSPACE_VAULT_ENABLED')==='1')throw new \RuntimeException('Transfers must remain disabled during boundary preparation');
  $identity=$this->vault->fetchAssociative('SELECT DATABASE() AS db,CURRENT_USER() AS account');
  $schemaCorrect=($identity['db']??null)==='workspace_vault';
  $accountCorrect=str_starts_with((string)($identity['account']??''),'workspace_vault_runtime@');
  $grants=$this->vault->fetchFirstColumn('SHOW GRANTS');
  $usage=false;$crud=false;$unexpected=false;
  foreach($grants as $grant){
   if(preg_match('/^GRANT USAGE ON \\*\\.\\* TO /i',$grant)&&!str_contains(strtoupper($grant),'WITH GRANT OPTION')){$usage=true;continue;}
   if(preg_match('/^GRANT (.+) ON `?workspace_vault`?\\.\\* TO /i',$grant,$m)&&!str_contains(strtoupper($grant),'WITH GRANT OPTION')){
    $permissions=array_map('trim',explode(',',strtoupper($m[1])));sort($permissions);
    if($permissions===['DELETE','INSERT','SELECT','UPDATE']){$crud=true;continue;}
   }
   $unexpected=true;
  }
  $portfolioBlocked=false;
  try{$this->vault->fetchOne('SELECT 1 FROM portfolio.portfolio_admin LIMIT 1');}
  catch(\Doctrine\DBAL\Exception\DriverException $e){for($cause=$e;$cause!==null;$cause=$cause->getPrevious()){if(in_array((int)$cause->getCode(),[1044,1142,1143],true)){$portfolioBlocked=true;break;}}}
  return ['schemaCorrect'=>$schemaCorrect,'accountCorrect'=>$accountCorrect,'minimalGrants'=>$usage&&$crud&&!$unexpected,'portfolioReadDenied'=>$portfolioBlocked,'repositoriesMigrated'=>false,'transfersEnabled'=>false];
 }
}
