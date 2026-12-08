<?php
declare(strict_types=1);
namespace App\Calendar\Google;
final class GoogleConfig
{
 public const SCOPE='https://www.googleapis.com/auth/calendar.readonly';
 private function value(string $key): string {return trim((string)(getenv($key)?:''));}
 public function enabled(): bool {
  $key=base64_decode($this->value('WORKSPACE_GOOGLE_TOKEN_KEY'),true);
  return $this->value('WORKSPACE_GOOGLE_ENABLED')==='1'
   &&str_ends_with($this->value('WORKSPACE_GOOGLE_CLIENT_ID'),'.apps.googleusercontent.com')
   &&$this->value('WORKSPACE_GOOGLE_CLIENT_SECRET')!==''
   &&filter_var($this->value('WORKSPACE_GOOGLE_REDIRECT_URI'),FILTER_VALIDATE_URL)!==false
   &&str_starts_with($this->value('WORKSPACE_GOOGLE_REDIRECT_URI'),'https://')
   &&is_string($key)&&strlen($key)===32&&extension_loaded('openssl');
 }
 public function requireEnabled(): void {if (!$this->enabled()) {throw new \RuntimeException('Google Calendar is not configured');}}
 public function key(): string {$this->requireEnabled();return base64_decode($this->value('WORKSPACE_GOOGLE_TOKEN_KEY'),true);}
 public function clientId(): string {$this->requireEnabled();return $this->value('WORKSPACE_GOOGLE_CLIENT_ID');}
 public function redirectUri(): string {$this->requireEnabled();return $this->value('WORKSPACE_GOOGLE_REDIRECT_URI');}
 public function secret(): string {$this->requireEnabled();return $this->value('WORKSPACE_GOOGLE_CLIENT_SECRET');}
}
