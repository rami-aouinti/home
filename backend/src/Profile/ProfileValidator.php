<?php
declare(strict_types=1);
namespace App\Profile;
final class ProfileValidator
{
 public function validate(array $body): array
 {
  $errors=[];
  foreach (['name'=>150,'headline'=>200,'summary'=>5000,'portraitUrl'=>255,'resumeUrl'=>255,'githubUrl'=>255] as $key=>$limit) {
   $value=$body[$key]??null;
   if (!is_string($value)||trim($value)===''||strlen($value)>$limit||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$value)) { $errors[$key]='Invalid or missing value'; }
  }
  foreach (['portraitUrl','resumeUrl'] as $key) {
   if (!isset($errors[$key]) && !preg_match('~^/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.[A-Za-z0-9]+$~D',$body[$key])) { $errors[$key]='Use a local asset path'; }
  }
  if (!isset($errors['githubUrl'])&&!preg_match('~^https://github\.com/[A-Za-z0-9-]{1,39}/?$~D',$body['githubUrl'])) { $errors['githubUrl']='Use a GitHub profile URL'; }
  return $errors+ContactSettings::errors($body['contact']??null);
 }
 public function normalize(array $body): array
 {
  $result=[];
  foreach (['name','headline','summary','portraitUrl','resumeUrl','githubUrl'] as $key) { $result[$key]=trim($body[$key]); }
  $result['contact']=ContactSettings::normalize($body['contact']);
  return $result;
 }
}
