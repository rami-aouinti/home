<?php
declare(strict_types=1);
namespace App\Recruiter;
use Doctrine\DBAL\Connection;
final readonly class CareerIntelligence {
 public function __construct(private Connection $db){}
 public function goal(int $owner):array{
  $r=$this->db->fetchAssociative('SELECT weekly_target,revision FROM workspace_career_goal WHERE owner_id=?',[$owner]);
  return $r===false?['target'=>10,'revision'=>0]:['target'=>(int)$r['weekly_target'],'revision'=>(int)$r['revision']];
 }
 public function saveGoal(int $owner,array $body):?array{
  $target=$body['target']??null;$rev=$body['revision']??null;
  if(!is_int($target)||$target<1||$target>200||!is_int($rev)||$rev<0)throw new \InvalidArgumentException('Goal must be 1–200 applications per week');
  $now=gmdate('Y-m-d H:i:s');
  $changed=$rev===0?$this->db->executeStatement('INSERT IGNORE INTO workspace_career_goal (owner_id,weekly_target,revision,updated_at) VALUES (?,?,1,?)',[$owner,$target,$now]):$this->db->executeStatement('UPDATE workspace_career_goal SET weekly_target=?,revision=revision+1,updated_at=? WHERE owner_id=? AND revision=?',[$target,$now,$owner,$rev]);
  return $changed===1?$this->goal($owner):null;
 }
 public function report(int $owner,\DateTimeZone $zone):array{
  $today=new \DateTimeImmutable('today',$zone);$week=$today->modify('monday this week');
  $from=$today->modify('-29 days')->format('Y-m-d');$until=$today->format('Y-m-d');
  $cohort=$this->db->fetchAssociative("SELECT COUNT(*) AS applications,COALESCE(SUM(EXISTS (SELECT 1 FROM portfolio_opportunity_event e WHERE e.opportunity_id=o.id AND e.status IN ('interview','offer','accepted')) OR o.status IN ('interview','offer','accepted')),0) AS progressed FROM portfolio_opportunity o WHERE o.applied_date BETWEEN ? AND ?",[$from,$until]);
  $salary=$this->db->fetchAssociative('SELECT COUNT(*) AS samples,ROUND(AVG((salary_min+salary_max)/2)) AS average_midpoint,MIN(salary_min) AS minimum,MAX(salary_max) AS maximum FROM portfolio_opportunity WHERE salary_min IS NOT NULL AND salary_max IS NOT NULL');
  $tech=[];$rows=$this->db->fetchFirstColumn("SELECT technologies FROM portfolio_opportunity WHERE technologies IS NOT NULL AND technologies<>'' ORDER BY updated_at DESC,id LIMIT 5001");
  $truncated=count($rows)>5000;foreach(array_slice($rows,0,5000) as $row){$seen=[];foreach(explode(',',$row) as $part){$label=trim($part);if($label==='')continue;$key=mb_strtolower($label);if(isset($seen[$key]))continue;$seen[$key]=true;$tech[$key]??=['name'=>$label,'total'=>0];$tech[$key]['total']++;}}
  usort($tech,static fn(array $a,array $b):int=>($b['total']<=>$a['total'])?:strcmp($a['name'],$b['name']));
  return ['goal'=>$this->goal($owner),'week'=>['from'=>$week->format('Y-m-d'),'until'=>$week->modify('+6 days')->format('Y-m-d'),'applications'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM portfolio_opportunity WHERE applied_date BETWEEN ? AND ?',[$week->format('Y-m-d'),$until])],'cohort'=>['from'=>$from,'until'=>$until,'applications'=>(int)$cohort['applications'],'progressed'=>(int)$cohort['progressed']],'daily'=>$this->db->fetchAllAssociative('SELECT applied_date AS day,COUNT(*) AS total FROM portfolio_opportunity WHERE applied_date BETWEEN ? AND ? GROUP BY applied_date ORDER BY applied_date',[$from,$until]),'salary'=>$salary,'locations'=>$this->db->fetchAllAssociative("SELECT location AS name,COUNT(*) AS total FROM portfolio_opportunity WHERE location IS NOT NULL AND location<>'' GROUP BY location ORDER BY total DESC,name LIMIT 10"),'technologies'=>array_slice($tech,0,12),'technologiesTruncated'=>$truncated,'missingApplicationDate'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM portfolio_opportunity WHERE applied_date IS NULL'),'interviews'=>$this->db->fetchAllAssociative('SELECT status,COUNT(*) AS total FROM workspace_interview WHERE owner_id=? GROUP BY status',[$owner])];
 }
 public static function csvCell(mixed $value):string{
  $s=(string)($value??'');return preg_match('/^(?:[\s\x00-\x1f]*[=+@-]|[\t\r\n])/u',$s)?"'".$s:$s;
 }
 public function export():array{
  $columns=['company','role','status','priority','location','work_mode','salary_min','salary_max','technologies','applied_date','follow_up_date','job_url'];
  $rows=$this->db->fetchAllAssociative('SELECT '.implode(',',$columns).' FROM portfolio_opportunity ORDER BY updated_at DESC,id LIMIT 10001');
  if(count($rows)>10000)throw new \InvalidArgumentException('Export exceeds 10000 applications');
  return ['columns'=>$columns,'rows'=>$rows];
 }
}
