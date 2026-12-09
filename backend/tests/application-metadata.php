<?php
declare(strict_types=1);
require __DIR__.'/../src/Calendar/Domain/EventRules.php';
require __DIR__.'/../src/Recruiter/ApplicationMetadata.php';
use App\Recruiter\ApplicationMetadata;
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Metadata assertion failed');}
$a=ApplicationMetadata::validate(['job_url'=>'https://example.test/jobs/1','salary_min'=>60000,'salary_max'=>75000,'follow_up_date'=>'2027-01-02','priority'=>'high']);
check($a['salary_min']===60000&&$a['priority']==='high');
check(ApplicationMetadata::validate([], $a)===$a);
check(ApplicationMetadata::validate(['job_url'=>null],$a)['job_url']===null);
foreach([['job_url'=>'javascript:alert(1)'],['salary_min'=>75000,'salary_max'=>60000],['priority'=>'unknown'],['follow_up_date'=>'2027-02-30']] as $input){$failed=false;try{ApplicationMetadata::validate($input);}catch(InvalidArgumentException){$failed=true;}check($failed);}
echo "Application metadata assertions passed\n";
