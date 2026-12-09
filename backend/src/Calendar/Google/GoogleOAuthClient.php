<?php
declare(strict_types=1);
namespace App\Calendar\Google;
final readonly class GoogleOAuthClient
{
 public function __construct(private GoogleConfig $config) {}
 public function exchange(string $code,string $verifier): array {
  return $this->tokens(['grant_type'=>'authorization_code','code'=>$code,'code_verifier'=>$verifier,'redirect_uri'=>$this->config->redirectUri()]);
 }
 public function refresh(string $refresh): array {
  return $this->tokens(['grant_type'=>'refresh_token','refresh_token'=>$refresh]);
 }
 private function tokens(array $fields): array {
  $fields+=['client_id'=>$this->config->clientId(),'client_secret'=>$this->config->secret()];
  $response=$this->post('https://oauth2.googleapis.com/token',$fields);
  if ($response['status']!==200) {throw new \RuntimeException('Google token request rejected');}
  $data=json_decode($response['body'],true,16,JSON_THROW_ON_ERROR);
  if (!is_array($data)||!is_string($data['access_token']??null)||$data['access_token']===''||!is_int($data['expires_in']??null)||strtolower((string)($data['token_type']??''))!=='bearer') {throw new \RuntimeException('Invalid Google token response');}
  if (isset($data['scope'])&&$data['scope']!==GoogleConfig::SCOPE) {throw new \RuntimeException('Unexpected Google scope');}
  return $data;
 }
 public function revoke(string $token): bool {return $this->post('https://oauth2.googleapis.com/revoke',['token'=>$token])['status']===200;}
 private function post(string $url,array $fields): array {
  $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\nConnection: close",'content'=>http_build_query($fields,'','&',PHP_QUERY_RFC3986),'timeout'=>10,'ignore_errors'=>true,'follow_location'=>0,'max_redirects'=>0],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
  $body=@file_get_contents($url,false,$ctx,0,65537);
  if ($body===false||strlen($body)>65536||!preg_match('/^HTTP\/\S+ (\d{3})\b/',$http_response_header[0]??'',$m)) {throw new \RuntimeException('Google request unavailable');}
  return ['status'=>(int)$m[1],'body'=>$body];
 }
}
