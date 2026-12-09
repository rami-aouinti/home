<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use App\Workspace\Infrastructure\{DocumentInventory,DocumentVersions};
$db=DriverManager::getConnection((new DsnParser(['mysql'=>'pdo_mysql']))->parse(getenv('DATABASE_URL')));
$db->beginTransaction();
try{
 $owner=2147483619;$store=new DocumentInventory($db,new DocumentVersions($db));
 $d=$store->save($owner,null,['title'=>'CI pin','category'=>'cv','status'=>'needed']);
 $db->insert('workspace_vault_document_pin',['owner_id'=>$owner,'document_id'=>$d['id'],'created_at'=>gmdate('Y-m-d H:i:s')]);
 $blocked=false;try{$store->delete($owner,$d['id'],1);}catch(InvalidArgumentException){$blocked=true;}
 if(!$blocked)throw new RuntimeException('Pinned document deleted');
 if($store->delete($owner+1,$d['id'],1))throw new RuntimeException('Cross owner deletion');
 $store->save($owner,$d['id'],['title'=>'CI pin','category'=>'cv','status'=>'archived','revision'=>1]);
 echo "Vault pin protection passed\n";
}finally{$db->rollBack();}
