<?php
declare(strict_types=1);
namespace App\Calendar\Google;
use Doctrine\DBAL\Connection;
final readonly class OAuthStateStore
{
 public function __construct(private Connection $db,private TokenVault $vault,private GoogleConfig $config) {}
 private function stateHash(string $state,string $session): string {return hash('sha256',$session.':'.$state);}
 private function base64url(string $bytes): string {return rtrim(strtr(base64_encode($bytes),'+/','-_'),'=');}
 public function begin(int $owner,string $session): array {
  $this->config->requireEnabled();
  $state=$this->base64url(random_bytes(32));$verifier=$this->base64url(random_bytes(64));
  $this->db->transactional(function()use($owner,$state,$verifier,$session):void {
   $this->db->executeStatement('DELETE FROM workspace_google_oauth_state WHERE expires_at<=UTC_TIMESTAMP() OR owner_id=?',[$owner]);
   $this->db->insert('workspace_google_oauth_state',['state_hash'=>$this->stateHash($state,$session),'owner_id'=>$owner,'verifier_cipher'=>$this->vault->seal($owner,'pkce',$verifier),'expires_at'=>gmdate('Y-m-d H:i:s',time()+600)]);
  });
  return ['authorizationUrl'=>'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['client_id'=>$this->config->clientId(),'redirect_uri'=>$this->config->redirectUri(),'response_type'=>'code','scope'=>GoogleConfig::SCOPE,'state'=>$state,'code_challenge'=>$this->base64url(hash('sha256',$verifier,true)),'code_challenge_method'=>'S256','access_type'=>'offline','prompt'=>'consent'],'','&',PHP_QUERY_RFC3986)];
 }
 public function consume(int $owner,string $state,string $session): ?string {
  if (!preg_match('/^[A-Za-z0-9_-]{43}$/D',$state)) {return null;}
  return $this->db->transactional(function()use($owner,$state,$session):?string {
   $hash=$this->stateHash($state,$session);
   $row=$this->db->fetchAssociative('SELECT verifier_cipher FROM workspace_google_oauth_state WHERE owner_id=? AND state_hash=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE',[$owner,$hash]);
   if ($row===false) {return null;}
   $this->db->delete('workspace_google_oauth_state',['owner_id'=>$owner,'state_hash'=>$hash]);
   return $this->vault->open($owner,'pkce',$row['verifier_cipher']);
  });
 }
}
