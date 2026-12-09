<?php
declare(strict_types=1);
namespace App\Workspace\Infrastructure;
final class VaultScanResult {
 public static function classify(int $exit,string $output):string {
  // Unknown, skipped, limited or failed scans never grant clearance.
  if(strlen($output)>65536)return 'error';
  if($exit===1)return 'infected';
  if($exit!==0)return 'error';
  if(!preg_match('/^(?:stream|stdin): OK\r?$/m',$output)||preg_match('/ERROR|WARNING|SKIPPED|LIMIT EXCEEDED/i',$output))return 'error';
  return 'cleared';
 }
}
