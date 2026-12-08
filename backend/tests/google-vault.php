<?php
declare(strict_types=1);
require __DIR__.'/../src/Calendar/Google/GoogleConfig.php';
require __DIR__.'/../src/Calendar/Google/TokenVault.php';
use App\Calendar\Google\GoogleConfig;
use App\Calendar\Google\TokenVault;
function check(bool $value):void {if (!$value) {throw new RuntimeException('Vault assertion failed');}}
putenv('WORKSPACE_GOOGLE_ENABLED=0');$config=new GoogleConfig();check(!$config->enabled());
putenv('WORKSPACE_GOOGLE_ENABLED=1');
putenv('WORKSPACE_GOOGLE_CLIENT_ID=test.apps.googleusercontent.com');
putenv('WORKSPACE_GOOGLE_CLIENT_SECRET=local-test-only');
putenv('WORKSPACE_GOOGLE_REDIRECT_URI=https://example.invalid/workspace');
putenv('WORKSPACE_GOOGLE_TOKEN_KEY='.base64_encode(random_bytes(32)));
check($config->enabled());$vault=new TokenVault($config);$cipher=$vault->seal(1,'access','test-token');check($vault->open(1,'access',$cipher)==='test-token');check($cipher!==$vault->seal(1,'access','test-token'));
foreach ([[2,'access',$cipher],[1,'refresh',$cipher],[1,'access',base64_encode(substr(base64_decode($cipher),0,-1).(chr(ord(substr(base64_decode($cipher),-1))^1)))]] as [$owner,$purpose,$value]) {
 $rejected=false;try {$vault->open($owner,$purpose,$value);}catch (RuntimeException) {$rejected=true;}check($rejected);
}
echo "Google vault assertions passed\n";
