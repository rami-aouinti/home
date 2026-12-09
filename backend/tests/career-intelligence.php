<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use App\Recruiter\CareerIntelligence;
foreach(['=1+1',' +SUM(A1)','-1+2','@SUM(A1)', "\tvalue"] as $v)if(CareerIntelligence::csvCell($v)!=="'".$v)throw new RuntimeException('Unsafe CSV cell');
if(CareerIntelligence::csvCell('Symfony')!=='Symfony'||CareerIntelligence::csvCell(null)!=='')throw new RuntimeException('CSV value changed');
echo "Career CSV assertions passed\n";
