<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use App\Workspace\Infrastructure\{VaultQuota,DocumentVersions,DocumentInventory,VaultBinaryVersions,VaultReadModel};
$db=DriverManager::getConnection((new DsnParser(['mysql'=>'pdo_mysql']))->parse(getenv('DATABASE_URL')));
$db->beginTransaction();
try{
 $a=2147483631;$b=2147483632;$quota=new VaultQuota($db);$versions=new DocumentVersions($db);$inventory=new DocumentInventory($db,$versions);$binary=new VaultBinaryVersions($db);$read=new VaultReadModel($db,$quota,$binary);
 $doc=$inventory->save($a,null,['title'=>'CI generic document','category'=>'cv','status'=>'needed']);$id=$doc['id'];
 if($versions->list($b,$id,1)!==null||$read->attachments($b,$id)!==null||$inventory->delete($b,$id,1))throw new RuntimeException('Cross owner metadata access');
 $obj=bin2hex(random_bytes(16));$quota->reserve($a,$obj,10485760,1);
 if($quota->usage($a)['bytes']!==10485760||$quota->usage($b)['bytes']!==0||$quota->commit($b,$obj))throw new RuntimeException('Quota isolation failed');
 $db->insert('workspace_vault_attachment',['object_id'=>$obj,'owner_id'=>$a,'document_id'=>$id,'mime'=>'application/pdf','version_no'=>1,'scan_state'=>'quarantined','created_at'=>gmdate('Y-m-d H:i:s')]);
 if(!$quota->commit($a,$obj))throw new RuntimeException('Commit failed');
 $rejected=false;try{$binary->select($a,$id,$obj,0);}catch(InvalidArgumentException){$rejected=true;}if(!$rejected)throw new RuntimeException('Quarantined object selected');
 if($binary->select($b,$id,$obj,0)!==null)throw new RuntimeException('Cross owner selection');
 for($i=0;$i<9;$i++)$quota->reserve($a,bin2hex(random_bytes(16)),10485760,1);
 $rejected=false;try{$quota->reserve($a,bin2hex(random_bytes(16)),1,1);}catch(InvalidArgumentException){$rejected=true;}if(!$rejected||$quota->usage($a)['bytes']!==VaultQuota::MAX_BYTES)throw new RuntimeException('Quota overflow');
 $inventory->save($a,$id,['title'=>'CI changed','category'=>'cv','status'=>'available','revision'=>1]);
 $restored=$versions->restore($a,$id,1,2);
 if($restored['title']!=='CI generic document'||(int)$restored['revision']!==3||$versions->restore($a,$id,1,2)!==null)throw new RuntimeException('Restore revision protection');
 echo "Vault ledger and owner isolation assertions passed\n";
}finally{$db->rollBack();}
