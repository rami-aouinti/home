<?php
declare(strict_types=1);
namespace App\Recruiter;
use Doctrine\DBAL\Connection;
final readonly class RecruiterStore
{
 public const STATUSES=['new','applied','interview','offer','accepted','rejected','withdrawn'];
 public function __construct(private Connection $db) {}
 private function text(mixed $v,int $max,bool $required=true): string
 {
  if (!is_string($v)||strlen($v)>$max||($required&&trim($v)==='')||!preg_match('//u',$v)) { throw new \InvalidArgumentException('Invalid field'); }
  return trim($v);
 }
 public function contact(array $body): void
 {
  $name=$this->text($body['name']??null,150); $email=$this->text($body['email']??null,254);
  if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { throw new \InvalidArgumentException('Invalid email'); }
  $company=$this->text($body['company']??'',150,false); $message=$this->text($body['message']??null,5000);
  $locale=$body['locale']??null;
  if (!in_array($locale,['de','en'],true)||($body['privacyAcknowledged']??false)!==true) { throw new \InvalidArgumentException('Language and privacy acknowledgement required'); }
  $this->db->insert('portfolio_contact',['id'=>bin2hex(random_bytes(16)),'name'=>$name,'email'=>$email,'company'=>$company,'message'=>$message,'locale'=>$locale,'status'=>'new','created_at'=>gmdate('Y-m-d H:i:s')]);
 }
 public function inbox(int $page): array { return $this->db->fetchAllAssociative('SELECT * FROM portfolio_contact ORDER BY created_at DESC,id DESC LIMIT 50 OFFSET '.(($page-1)*50)); }
 public function contactStatus(string $id,mixed $status): bool
 {
  if (!in_array($status,['new','read','archived'],true)) { throw new \InvalidArgumentException('Invalid status'); }
  if ($this->db->fetchOne('SELECT id FROM portfolio_contact WHERE id=?',[$id])===false) { return false; }
  $this->db->update('portfolio_contact',['status'=>$status],['id'=>$id]); return true;
 }
 public function deleteContact(string $id): bool { return $this->db->delete('portfolio_contact',['id'=>$id])===1; }
 public function opportunities(int $page): array { return $this->db->fetchAllAssociative('SELECT * FROM portfolio_opportunity ORDER BY updated_at DESC,id DESC LIMIT 50 OFFSET '.(($page-1)*50)); }
 public function saveOpportunity(?string $id,array $body,int $actor): ?array
 {
  $company=$this->text($body['company']??null,150); $role=$this->text($body['role']??null,200); $notes=$this->text($body['notes']??'',10000,false);
  $status=$body['status']??null; if (!in_array($status,self::STATUSES,true)) { throw new \InvalidArgumentException('Invalid opportunity status'); }
  $now=gmdate('Y-m-d H:i:s'); $data=['company'=>$company,'role'=>$role,'notes'=>$notes,'status'=>$status,'updated_at'=>$now];
  return $this->db->transactional(function () use ($id,$body,$actor,$data,$now,$status): ?array {
   if ($id===null) { $id=bin2hex(random_bytes(16)); $this->db->insert('portfolio_opportunity',$data+['id'=>$id,'created_at'=>$now,'revision'=>1]); }
   else {
    $revision=$body['revision']??null; if (!is_int($revision)||$revision<1) { throw new \InvalidArgumentException('Revision required'); }
    $changed=$this->db->executeStatement('UPDATE portfolio_opportunity SET company=?,role=?,notes=?,status=?,updated_at=?,revision=revision+1 WHERE id=? AND revision=?',[$data['company'],$data['role'],$data['notes'],$status,$now,$id,$revision]);
    if ($changed!==1) { return null; }
   }
   $this->db->insert('portfolio_opportunity_event',['opportunity_id'=>$id,'status'=>$status,'actor_id'=>$actor,'created_at'=>$now]);
   return $this->db->fetchAssociative('SELECT * FROM portfolio_opportunity WHERE id=?',[$id])?:null;
  });
 }
 public function history(string $id): array { return $this->db->fetchAllAssociative('SELECT status,actor_id,created_at FROM portfolio_opportunity_event WHERE opportunity_id=? ORDER BY id DESC LIMIT 50',[$id]); }
 public function deleteOpportunity(string $id): bool { return $this->db->delete('portfolio_opportunity',['id'=>$id])===1; }
 public function countCv(string $locale,string $template): void
 {
  $this->db->executeStatement('INSERT INTO portfolio_cv_requests (day,locale,template,requests) VALUES (UTC_DATE(),?,?,1) ON DUPLICATE KEY UPDATE requests=requests+1',[$locale,$template]);
 }
 public function stats(): array
 {
  return ['inbox'=>$this->db->fetchAllAssociative('SELECT status,COUNT(*) AS total FROM portfolio_contact GROUP BY status'),'opportunities'=>$this->db->fetchAllAssociative('SELECT status,COUNT(*) AS total FROM portfolio_opportunity GROUP BY status'),'cvRequests'=>$this->db->fetchAllAssociative('SELECT locale,template,SUM(requests) AS total FROM portfolio_cv_requests WHERE day>=UTC_DATE()-INTERVAL 29 DAY GROUP BY locale,template')];
 }
}
