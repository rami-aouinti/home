<?php
declare(strict_types=1);
namespace App\Calendar\Google;
final readonly class GoogleAuthorization
{
 public function __construct(private OAuthStateStore $states,private ConnectionStore $connections,private GoogleOAuthClient $client,private GoogleConfig $config) {}
 public function begin(int $owner,string $session): array {
  return $this->connections->locked($owner,function(?array $row)use($owner,$session):array {
   if ($row!==null) {throw new \InvalidArgumentException('Disconnect existing Google account first');}
   return $this->states->begin($owner,$session);
  });
 }
 public function complete(int $owner,string $session,string $state,string $code): void {
  $this->config->requireEnabled();
  if ($code===''||strlen($code)>4096) {throw new \InvalidArgumentException('Invalid authorization code');}
  // Consume in its own transaction so unsuccessful token exchange cannot replay state.
  $verifier=$this->states->consume($owner,$state,$session);
  if ($verifier===null) {throw new \InvalidArgumentException('Invalid or expired OAuth state');}
  $this->connections->locked($owner,function(?array $row)use($owner,$code,$verifier):void {
   if ($row!==null) {throw new \InvalidArgumentException('Google account already connected');}
   $data=$this->client->exchange($code,$verifier);
   if (($data['scope']??null)!==GoogleConfig::SCOPE||!is_string($data['refresh_token']??null)) {throw new \RuntimeException('Google did not grant required offline read-only access');}
   $this->connections->save($owner,$data['access_token'],$data['refresh_token'],$data['expires_in'],GoogleConfig::SCOPE);
  });
 }
 public function accessToken(int $owner): string {
  $this->config->requireEnabled();
  return $this->connections->locked($owner,function(?array $row)use($owner):string {
   if ($row===null) {throw new \InvalidArgumentException('Google account not connected');}
   if (strtotime($row['expires_at'].' UTC')>time()+60) {return $this->connections->token($owner,$row,'access')??throw new \RuntimeException('Access token missing');}
   $refresh=$this->connections->token($owner,$row,'refresh')??throw new \RuntimeException('Reconnect Google account');
   $data=$this->client->refresh($refresh);
   $this->connections->save($owner,$data['access_token'],$data['refresh_token']??$refresh,$data['expires_in'],GoogleConfig::SCOPE);
   return $data['access_token'];
  });
 }
 public function disconnect(int $owner): array {
  return $this->connections->locked($owner,function(?array $row)use($owner):array {
   $revoked=false;
   if ($row!==null&&$this->config->enabled()) {
    try {$token=$this->connections->token($owner,$row,'refresh')??$this->connections->token($owner,$row,'access');$revoked=$token!==null&&$this->client->revoke($token);}catch (\Throwable) {}
   }
   $this->connections->remove($owner);
   return ['connected'=>false,'providerRevoked'=>$revoked];
  });
 }
}
