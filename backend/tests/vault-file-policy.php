<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use App\Workspace\Infrastructure\VaultFilePolicy;
$p=new VaultFilePolicy();
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0uUAAAAASUVORK5CYII=',true);
if($p->inspect($png)['mime']!=='image/png')throw new RuntimeException('PNG identification failed');
foreach(['','<svg xmlns="http://www.w3.org/2000/svg"></svg>','<?php echo 1;','%PDF-1.7 truncated',str_repeat('x',10485761)] as $bad){
 $rejected=false;try{$p->inspect($bad);}catch(InvalidArgumentException){$rejected=true;}if(!$rejected)throw new RuntimeException('Unsupported input accepted');
}
echo "Vault file policy assertions passed\n";
