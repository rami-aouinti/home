<?php
declare(strict_types=1);
namespace App\Recruiter;
use Doctrine\DBAL\Connection;
use App\Calendar\Domain\EventRules;
final readonly class NetworkStore {
 public function __construct(private Connection $db){}
 private function table(string $kind):string{return match($kind){'companies'=>'workspace_company','contacts'=>'workspace_recruiter',default=>throw new \InvalidArgumentException('Invalid directory')};}
 private function text(mixed $v,int $max,bool $required=false):string{if(!is_string($v)||strlen($v)>$max||!preg_match('//u',$v)||($required&&trim($v)===''))throw new \InvalidArgumentException('Invalid text field');return trim($v);}
 private function id(mixed $v):?string{if($v===null||$v==='')return null;if(!is_string($v)||!preg_match('/^[a-f0-9]{32}$/D',$v))throw new \InvalidArgumentException('Invalid association');return $v;}
 public function list(int $owner,string $kind,int $page,string $q):array{
  $table=$this->table($kind);$q=$this->text($q,200);
  $where='owner_id=? AND LOCATE(?,name)>0';$params=[$owner,$q];
  return ['items'=>$this->db->fetchAllAssociative('SELECT * FROM '.$table.' WHERE '.$where.' ORDER BY name,id LIMIT 30 OFFSET '.(($page-1)*30),$params),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM '.$table.' WHERE '.$where,$params),'page'=>$page,'pageSize'=>30];
 }
 public function save(int $owner,string $kind,?string $id,array $body):?array{
  $table=$this->table($kind);$data=['name'=>$this->text($body['name']??null,150,true),'notes'=>$this->text($body['notes']??'',8000),'updated_at'=>gmdate('Y-m-d H:i:s')];
  if($kind==='companies'){$url=$this->text($body['website']??'',1000);if($url!==''&&(!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true)||parse_url($url,PHP_URL_USER)!==null))throw new \InvalidArgumentException('Invalid website');$data+=['website'=>$url?:null,'location'=>$this->text($body['location']??'',200)];}
  else{$email=$this->text($body['email']??'',254);if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Invalid email');$data+=['email'=>$email?:null,'phone'=>$this->text($body['phone']??'',60),'role'=>$this->text($body['role']??'',150),'company_id'=>$this->id($body['company_id']??null),'opportunity_id'=>$this->id($body['opportunity_id']??null)];}
  return $this->db->transactional(function()use($owner,$id,$kind,$table,$data,$body):?array{
   if($kind==='contacts'){
    if($data['company_id']!==null&&$this->db->fetchOne('SELECT id FROM workspace_company WHERE owner_id=? AND id=? FOR SHARE',[$owner,$data['company_id']])===false)throw new \InvalidArgumentException('Company not found');
    if($data['opportunity_id']!==null&&$this->db->fetchOne('SELECT id FROM portfolio_opportunity WHERE id=? FOR SHARE',[$data['opportunity_id']])===false)throw new \InvalidArgumentException('Application not found');
   }
   if($id===null){$id=bin2hex(random_bytes(16));$this->db->insert($table,$data+['id'=>$id,'owner_id'=>$owner,'revision'=>1]);}
   else{$rev=EventRules::revision($body['revision']??null);if($this->db->update($table,$data+['revision'=>$rev+1],['owner_id'=>$owner,'id'=>$id,'revision'=>$rev])!==1)return null;}
   return $this->db->fetchAssociative('SELECT * FROM '.$table.' WHERE owner_id=? AND id=?',[$owner,$id])?:null;
  });
 }
 public function delete(int $owner,string $kind,string $id,int $revision):bool{
  try{return $this->db->delete($this->table($kind),['owner_id'=>$owner,'id'=>$id,'revision'=>$revision])===1;}
  catch(\Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException){throw new \InvalidArgumentException('Unlink associated contacts before deleting this company');}
 }
 public function history(int $owner,string $id,int $page):array{
  $params=[$owner,$id];return ['items'=>$this->db->fetchAllAssociative('SELECT id,channel,exchange_date,summary,created_at FROM workspace_recruiter_exchange WHERE owner_id=? AND recruiter_id=? ORDER BY exchange_date DESC,created_at DESC,id DESC LIMIT 30 OFFSET '.(($page-1)*30),$params),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM workspace_recruiter_exchange WHERE owner_id=? AND recruiter_id=?',$params),'page'=>$page];
 }
 public function exchange(int $owner,string $id,array $body):array{
  $channel=$body['channel']??null;if(!in_array($channel,['email','phone','linkedin','meeting','other'],true))throw new \InvalidArgumentException('Invalid channel');
  $data=['id'=>bin2hex(random_bytes(16)),'owner_id'=>$owner,'recruiter_id'=>$id,'channel'=>$channel,'exchange_date'=>EventRules::date($body['exchange_date']??null),'summary'=>$this->text($body['summary']??null,4000,true),'created_at'=>gmdate('Y-m-d H:i:s')];
  return $this->db->transactional(function()use($owner,$id,$data):array{if($this->db->fetchOne('SELECT id FROM workspace_recruiter WHERE owner_id=? AND id=? FOR UPDATE',[$owner,$id])===false)throw new \InvalidArgumentException('Contact not found');$this->db->insert('workspace_recruiter_exchange',$data);return $data;});
 }
 public function deleteExchange(int $owner,string $id,string $exchange):bool{return $this->db->delete('workspace_recruiter_exchange',['owner_id'=>$owner,'recruiter_id'=>$id,'id'=>$exchange])===1;}
}
