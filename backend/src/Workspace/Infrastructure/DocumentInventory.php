<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
use App\Calendar\Domain\EventRules;
final readonly class DocumentInventory {
 public const CATEGORIES=['cv','cover_letter','diploma','certificate','contract','administrative','other'];
 public const STATUSES=['needed','available','archived'];
 public function __construct(private Connection $db,private DocumentVersions $versions){}
 public function list(int $owner,int $page,string $category,string $query,string $filter='',string $today=''):array{
  if($category!==''&&!in_array($category,self::CATEGORIES,true))throw new \InvalidArgumentException('Invalid category');
  if(strlen($query)>200||!preg_match('//u',$query))throw new \InvalidArgumentException('Invalid search');
  $where='owner_id=?';$params=[$owner];
  if($category!==''){$where.=' AND category=?';$params[]=$category;}
  if($query!==''){$where.=' AND (LOCATE(?,title)>0 OR LOCATE(?,tags)>0)';$params[]=$query;$params[]=$query;}
  if($filter!==''){$today=EventRules::date($today);switch($filter){case 'needed':$where.=" AND status='needed'";break;case 'expired':$where.=" AND status<>'archived' AND expires_on<?";$params[]=$today;break;case 'expiring':$where.=" AND status<>'archived' AND expires_on BETWEEN ? AND DATE_ADD(?,INTERVAL 30 DAY)";$params[]=$today;$params[]=$today;break;case 'archived':$where.=" AND status='archived'";break;default:throw new \InvalidArgumentException('Invalid filter');}}
  return ['items'=>$this->db->fetchAllAssociative('SELECT id,title,category,status,revision,updated_at,tags,expires_on,reminder_days,(SELECT COUNT(*) FROM workspace_vault_attachment a WHERE a.owner_id=workspace_document_record.owner_id AND a.document_id=workspace_document_record.id) AS attachment_count FROM workspace_document_record WHERE '.$where.' ORDER BY updated_at DESC,id DESC LIMIT 30 OFFSET '.(($page-1)*30),$params),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_document_record WHERE '.$where,$params),'page'=>$page,'pageSize'=>30,'storageEnabled'=>false];
 }
 public function save(int $owner,?string $id,array $body):?array{
  $title=$body['title']??null;$category=$body['category']??null;$status=$body['status']??null;
  if(!is_string($title)||trim($title)===''||strlen($title)>200||!preg_match('//u',$title)||!in_array($category,self::CATEGORIES,true)||!in_array($status,self::STATUSES,true))throw new \InvalidArgumentException('Invalid document metadata');
  $now=gmdate('Y-m-d H:i:s');$data=['title'=>trim($title),'category'=>$category,'status'=>$status,'updated_at'=>$now];
  return $this->db->transactional(function()use($owner,$id,$body,$data,$now):?array{
   if($id===null){$id=bin2hex(random_bytes(16));$this->db->insert('workspace_document_record',$data+\App\Workspace\Domain\DocumentIntelligenceRules::metadata($body)+['id'=>$id,'owner_id'=>$owner,'revision'=>1,'created_at'=>$now]);}
   else{$rev=EventRules::revision($body['revision']??null);$previous=$this->db->fetchAssociative('SELECT tags,expires_on,reminder_days FROM workspace_document_record WHERE owner_id=? AND id=? AND revision=? FOR UPDATE',[$owner,$id,$rev]);if($previous===false)return null;if($this->db->update('workspace_document_record',$data+\App\Workspace\Domain\DocumentIntelligenceRules::metadata($body,$previous)+['revision'=>$rev+1],['owner_id'=>$owner,'id'=>$id,'revision'=>$rev])!==1)return null;}
   $this->versions->snapshot($owner,$id);
   return $this->db->fetchAssociative('SELECT id,title,category,status,revision,updated_at,tags,expires_on,reminder_days FROM workspace_document_record WHERE owner_id=? AND id=?',[$owner,$id])?:null;
  });
 }
 public function delete(int $owner,string $id,int $revision):bool{try{return $this->db->delete('workspace_document_record',['owner_id'=>$owner,'id'=>$id,'revision'=>$revision])===1;}catch(\Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException){throw new \InvalidArgumentException('Document has retained vault files or an isolated registry pin; archive instead');}}
}
