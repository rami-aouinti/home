<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use App\Workspace\Domain\DocumentIntelligenceRules;
$r=DocumentIntelligenceRules::metadata(['tags'=>' PHP, php, Symfony ','expires_on'=>'2028-02-29','reminder_days'=>30]);
if($r!==['tags'=>'PHP, Symfony','expires_on'=>'2028-02-29','reminder_days'=>30])throw new RuntimeException('Normalization failed');
if(DocumentIntelligenceRules::metadata(['expires_on'=>null],$r)['reminder_days']!==null)throw new RuntimeException('Reminder not cleared');
foreach([['expires_on'=>'2027-02-29'],['reminder_days'=>9],['tags'=>str_repeat('x',51)]] as $bad){$rejected=false;try{DocumentIntelligenceRules::metadata($bad);}catch(InvalidArgumentException){$rejected=true;}if(!$rejected)throw new RuntimeException('Invalid metadata accepted');}
echo "Document intelligence assertions passed\n";
