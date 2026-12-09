<?php
declare(strict_types=1);
// Real DBAL integration against the migrated CI database. No Google API calls.
require __DIR__.'/../vendor/autoload.php';
use App\Calendar\Google\GoogleConfig;
use App\Calendar\Google\TokenVault;
use App\Calendar\Google\OAuthStateStore;
use Doctrine\DBAL\DriverManager;
function check(bool $value,string $message):void {if(!$value)throw new RuntimeException($message);}
putenv('WORKSPACE_GOOGLE_ENABLED=1');
putenv('WORKSPACE_GOOGLE_CLIENT_ID=test.apps.googleusercontent.com');
putenv('WORKSPACE_GOOGLE_CLIENT_SECRET=local-test-only');
putenv('WORKSPACE_GOOGLE_REDIRECT_URI=https://example.invalid/workspace/google-calendar/callback');
putenv('WORKSPACE_GOOGLE_TOKEN_KEY='.base64_encode(random_bytes(32)));
$url=getenv('DATABASE_URL');if(!$url)throw new RuntimeException('DATABASE_URL missing');
$parser=new \Doctrine\DBAL\Tools\DsnParser(['mysql'=>'pdo_mysql']);
$db=DriverManager::getConnection($parser->parse($url));
$config=new GoogleConfig();$store=new OAuthStateStore($db,new TokenVault($config),$config);
$owner=2147483640;$session=hash('sha256','ci-session');$other=hash('sha256','other-session');
$db->beginTransaction();
try {
 $start=$store->begin($owner,$session);
 parse_str((string)parse_url($start['authorizationUrl'],PHP_URL_QUERY),$query);
 $state=$query['state'];
 check($store->consume($owner,$state,$other)===null,'Wrong session accepted');
 check($store->consume($owner-1,$state,$session)===null,'Wrong owner accepted');
 $verifier=$store->consume($owner,$state,$session);
 check(is_string($verifier),'Correct session could not consume state');
 check(rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=')===$query['code_challenge'],'PKCE mismatch');
 check($store->consume($owner,$state,$session)===null,'State replay accepted');
 $start=$store->begin($owner,$session);parse_str((string)parse_url($start['authorizationUrl'],PHP_URL_QUERY),$query);
 $db->executeStatement('UPDATE workspace_google_oauth_state SET expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 SECOND) WHERE owner_id=?',[$owner]);
 check($store->consume($owner,$query['state'],$session)===null,'Expired state accepted');
} finally {$db->rollBack();}
echo "Google OAuth state assertions passed\n";
