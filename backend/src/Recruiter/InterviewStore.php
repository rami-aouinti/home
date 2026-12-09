<?php
declare(strict_types=1);
namespace App\Recruiter;
use Doctrine\DBAL\Connection;
use App\Calendar\Domain\EventRules;
final readonly class InterviewStore {
 public function __construct(private Connection $db){}
 public function list(int $owner,int $page,string $status):array {
  if($status!==''&&!in_array($status,InterviewRules::STATUSES,true))throw new \InvalidArgumentException('Invalid status');
  $where='i.owner_id=?';$params=[$owner];if($status!==''){$where.=' AND i.status=?';$params[]=$status;}
  return ['items'=>$this->db->fetchAllAssociative('SELECT i.*,o.company,o.role FROM workspace_interview i LEFT JOIN portfolio_opportunity o ON o.id=i.opportunity_id WHERE '.$where.' ORDER BY i.interview_date IS NULL,i.interview_date DESC,i.id LIMIT 30 OFFSET '.(($page-1)*30),$params),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_interview i WHERE '.$where,$params),'page'=>$page,'pageSize'=>30];
 }
 public function save(int $owner,?string $id,array $body):?array {
  $data=InterviewRules::validate($body);$now=gmdate('Y-m-d H:i:s');
  return $this->db->transactional(function()use($owner,$id,$body,$data,$now):?array{
   if($data['opportunity_id']!==null&&$this->db->fetchOne('SELECT id FROM portfolio_opportunity WHERE id=? FOR SHARE',[$data['opportunity_id']])===false)throw new \InvalidArgumentException('Application not found');
   if($id===null){$id=bin2hex(random_bytes(16));$this->db->insert('workspace_interview',$data+['id'=>$id,'owner_id'=>$owner,'revision'=>1,'created_at'=>$now,'updated_at'=>$now]);}
   else{$rev=EventRules::revision($body['revision']??null);if($this->db->update('workspace_interview',$data+['revision'=>$rev+1,'updated_at'=>$now],['id'=>$id,'owner_id'=>$owner,'revision'=>$rev])!==1)return null;}
   return $this->db->fetchAssociative('SELECT i.*,o.company,o.role FROM workspace_interview i LEFT JOIN portfolio_opportunity o ON o.id=i.opportunity_id WHERE i.owner_id=? AND i.id=?',[$owner,$id])?:null;
  });
 }
 public function delete(int $owner,string $id,int $revision):bool{return $this->db->delete('workspace_interview',['owner_id'=>$owner,'id'=>$id,'revision'=>$revision])===1;}
}
