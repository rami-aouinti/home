<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use App\Workspace\Infrastructure\IsolatedVaultRepository;
$url=getenv('VAULT_TEST_DATABASE_URL');
if(!$url)throw new RuntimeException('Dedicated disposable test database required');
$db=DriverManager::getConnection((new DsnParser(['mysql'=>'pdo_mysql']))->parse($url));
if($db->fetchOne('SELECT DATABASE()')!=='workspace_vault_test')throw new RuntimeException('Refusing non-test schema');
$db->beginTransaction();
try{
 $repo=new IsolatedVaultRepository($db);$owner=2147483620;$other=$owner+1;$doc=bin2hex(random_bytes(16));$id=bin2hex(random_bytes(16));
 $db->insert('vault_document',['owner_id'=>$owner,'document_id'=>$doc]);
 if($repo->reserve($owner,$doc,$id,1024,1,'application/pdf')!==1)throw new RuntimeException('Version allocation');
 if($repo->usage($owner)['bytes']!==1024||$repo->objects($other,$doc)!==[]||$repo->commit($other,$doc,$id))throw new RuntimeException('Isolation failure');
 if(!$repo->commit($owner,$doc,$id))throw new RuntimeException('Commit failure');
 $blocked=false;try{$repo->select($owner,$doc,$id,0);}catch(InvalidArgumentException){$blocked=true;}if(!$blocked)throw new RuntimeException('Quarantine bypass');
 if(!$repo->recordVerdict($owner,$doc,$id,'cleared'))throw new RuntimeException('Verdict failure');
 if($repo->select($owner,$doc,$id,0)!==['revision'=>1,'activeId'=>$id]||$repo->select($owner,$doc,$id,0)!==null||$repo->select($other,$doc,$id,0)!==null)throw new RuntimeException('Selection isolation or revision failure');
 if($repo->history($owner,$doc,1)['total']!==1||$repo->history($other,$doc,1)['total']!==0)throw new RuntimeException('History isolation');
 $db->update('vault_object',['scanned_at'=>'2000-01-01 00:00:00'],['id'=>$id]);
 if($repo->selection($owner,$doc)['activeId']!==null)throw new RuntimeException('Stale scan exposed active object');
 if(!$repo->recordVerdict($owner,$doc,$id,'infected')||$repo->selection($owner,$doc)['activeId']!==null)throw new RuntimeException('Rescan verdict not enforced');
 if($repo->object($other,$doc,$id)!==null||$repo->recordVerdict($other,$doc,$id,'cleared'))throw new RuntimeException('Cross owner object access');
 $secondDoc=bin2hex(random_bytes(16));$db->insert('vault_document',['owner_id'=>$owner,'document_id'=>$secondDoc]);
 if($repo->object($owner,$secondDoc,$id)!==null||$repo->commit($owner,$secondDoc,$id)||$repo->recordVerdict($owner,$secondDoc,$id,'cleared'))throw new RuntimeException('Cross document object access');
 $pendingId=bin2hex(random_bytes(16));if($repo->reserve($owner,$doc,$pendingId,2048,1,'image/png')!==2)throw new RuntimeException('Version monotonicity');
 if($repo->recordVerdict($owner,$doc,$pendingId,'cleared'))throw new RuntimeException('Pending object clearance');
 $before=$repo->usage($owner);
 foreach([[0,1,'application/pdf'],[10485761,1,'application/pdf'],[100,0,'application/pdf'],[100,1,'text/html']] as [$bytes,$key,$mime]){
  $blocked=false;try{$repo->reserve($owner,$doc,bin2hex(random_bytes(16)),$bytes,$key,$mime);}catch(InvalidArgumentException){$blocked=true;}
  if(!$blocked||$repo->usage($owner)!==$before)throw new RuntimeException('Invalid reservation changed quota');
 }
 $db->update('vault_quota',['reserved_objects'=>200],['owner_id'=>$owner]);
 $blocked=false;try{$repo->reserve($owner,$doc,bin2hex(random_bytes(16)),1024,1,'application/pdf');}catch(InvalidArgumentException){$blocked=true;}
 if(!$blocked||$repo->usage($owner)['objects']!==200)throw new RuntimeException('Object quota bypass');
 $db->update('vault_quota',['reserved_objects'=>$before['objects'],'reserved_bytes'=>104857600],['owner_id'=>$owner]);
 $blocked=false;try{$repo->reserve($owner,$doc,bin2hex(random_bytes(16)),1,1,'application/pdf');}catch(InvalidArgumentException){$blocked=true;}
 if(!$blocked||$repo->usage($owner)['bytes']!==104857600)throw new RuntimeException('Byte quota bypass');
 $db->update('vault_quota',['reserved_objects'=>$before['objects'],'reserved_bytes'=>$before['bytes']],['owner_id'=>$owner]);
 if($repo->reserve($owner,$doc,bin2hex(random_bytes(16)),1,1,'application/pdf')!==3)throw new RuntimeException('Failed reservation consumed a version');
 echo "Isolated vault repository assertions passed\n";
}finally{$db->rollBack();}
