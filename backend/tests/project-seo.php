<?php
declare(strict_types=1);
require __DIR__.'/../src/Project/ProjectSeo.php';
use App\Project\ProjectSeo;
$p=['id'=>'test','name'=>'<script>alert(1)</script>','summary'=>'A & B','visible'=>true,'tags'=>['PHP'],'architecture'=>[]];
$hidden=['id'=>'hidden','visible'=>false];
$html=ProjectSeo::page($p,'en',false);
if(str_contains($html,'<script>alert(1)</script>')||!str_contains($html,'&lt;script&gt;')||!str_contains($html,'https://bro-world.tech/en/projects/test')||str_contains($html,'hreflang="de"'))throw new RuntimeException('Invalid SEO HTML');
if(ProjectSeo::find([$hidden],'hidden')!==null)throw new RuntimeException('Hidden project exposed');
$xml=ProjectSeo::sitemap([$p,$hidden],[$p]);
if(str_contains($xml,'projects/hidden')||!str_contains($xml,'/en/projects/test'))throw new RuntimeException('Invalid sitemap');
echo "Project SEO tests passed\n";
