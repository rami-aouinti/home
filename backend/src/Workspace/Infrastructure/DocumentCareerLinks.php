<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
use Doctrine\DBAL\Connection;
final readonly class DocumentCareerLinks {
 public function __construct(private Connection $db){}
 private function mapping(string $kind):array{return match($kind){'applications'=>['workspace_document_application','opportunity_id'],'interviews'=>['workspace_document_interview','interview_id'],default=>throw new \InvalidArgumentException('Invalid link kind')};}
 public function targets(int $owner,string $kind,string $query):array{
  $this->mapping($kind);
  if(strlen($query)>200||!preg_match('//u',$query))throw new \InvalidArgumentException('Invalid search');
  if($kind==='applications')return $this->db->fetchAllAssociative("SELECT id,CONCAT(company,' — ',role) AS label FROM portfolio_opportunity WHERE LOCATE(?,company)>0 OR LOCATE(?,role)>0 ORDER BY updated_at DESC,id LIMIT 30",[$query,$query]);
  return $this->db->fetchAllAssociative('SELECT id,title AS label FROM workspace_interview WHERE owner_id=? AND LOCATE(?,title)>0 ORDER BY updated_at DESC,id LIMIT 30',[$owner,$query]);
 }
 private function targetExists(int $owner,string $kind,string $target,bool $lock=false):bool{
  $this->mapping($kind);$suffix=$lock?' FOR SHARE':'';
  return ($kind==='applications'?$this->db->fetchOne('SELECT id FROM portfolio_opportunity WHERE id=?'.$suffix,[$target]):$this->db->fetchOne('SELECT id FROM workspace_interview WHERE owner_id=? AND id=?'.$suffix,[$owner,$target]))!==false;
 }
 public function documents(int $owner,string $kind,string $target):?array{
  [$table,$column]=$this->mapping($kind);if(!$this->targetExists($owner,$kind,$target))return null;
  return $this->db->fetchAllAssociative('SELECT d.id,d.title,d.category,d.status,l.created_at FROM '.$table.' l JOIN workspace_document_record d ON d.owner_id=l.owner_id AND d.id=l.document_id WHERE l.owner_id=? AND l.'.$column.'=? ORDER BY d.title,d.id LIMIT 200',[$owner,$target]);
 }
 public function links(int $owner,string $document):?array{
  if($this->db->fetchOne('SELECT id FROM workspace_document_record WHERE owner_id=? AND id=?',[$owner,$document])===false)return null;
  return ['applications'=>$this->db->fetchAllAssociative("SELECT o.id,CONCAT(o.company,' — ',o.role) AS label FROM workspace_document_application l JOIN portfolio_opportunity o ON o.id=l.opportunity_id WHERE l.owner_id=? AND l.document_id=? ORDER BY o.company,o.id LIMIT 200",[$owner,$document]),'interviews'=>$this->db->fetchAllAssociative('SELECT i.id,i.title AS label FROM workspace_document_interview l JOIN workspace_interview i ON i.owner_id=l.owner_id AND i.id=l.interview_id WHERE l.owner_id=? AND l.document_id=? ORDER BY i.title,i.id LIMIT 200',[$owner,$document])];
 }
 public function change(int $owner,string $document,string $kind,string $target,bool $attach):bool{
  [$table,$column]=$this->mapping($kind);
  return $this->db->transactional(function()use($owner,$document,$kind,$target,$attach,$table,$column):bool{
   if($this->db->fetchOne('SELECT id FROM workspace_document_record WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$document])===false||!$this->targetExists($owner,$kind,$target,true))return false;
   $key=['owner_id'=>$owner,'document_id'=>$document,$column=>$target];
   if(!$attach){$this->db->delete($table,$key);return true;}
   if($this->db->fetchOne('SELECT 1 FROM '.$table.' WHERE owner_id=? AND document_id=? AND '.$column.'=?',[$owner,$document,$target])!==false)return true;
   if((int)$this->db->fetchOne('SELECT COUNT(*) FROM '.$table.' WHERE owner_id=? AND document_id=?',[$owner,$document])>=200)throw new \InvalidArgumentException('Document link limit reached');
   $this->db->insert($table,$key+['created_at'=>gmdate('Y-m-d H:i:s')]);return true;
  });
 }
}
