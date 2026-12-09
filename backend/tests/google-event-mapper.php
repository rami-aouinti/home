<?php
declare(strict_types=1);
require __DIR__.'/../src/Calendar/Domain/EventRules.php';
require __DIR__.'/../src/Calendar/Google/GoogleEventMapper.php';
use App\Calendar\Google\GoogleEventMapper;
function check(bool $v):void{if(!$v){throw new RuntimeException('Mapper assertion failed');}}
$a=GoogleEventMapper::map(['id'=>'a','summary'=>'Meeting','start'=>['dateTime'=>'2026-12-09T14:00:00+01:00'],'end'=>['dateTime'=>'2026-12-09T15:00:00+01:00']]);check($a['start_at']==='2026-12-09 13:00:00');
$b=GoogleEventMapper::map(['id'=>'b','start'=>['date'=>'2026-12-09'],'end'=>['date'=>'2026-12-10']]);check($b['all_day']===1&&$b['end_date']==='2026-12-10');
check(GoogleEventMapper::map(['status'=>'cancelled'])===null);
$failed=false;try{GoogleEventMapper::map(['id'=>'c','start'=>['date'=>'2026-02-30'],'end'=>['date'=>'2026-03-03']]);}catch(InvalidArgumentException){$failed=true;}check($failed);
echo "Google event mapper assertions passed\n";
