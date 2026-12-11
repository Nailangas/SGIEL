<?php
declare(strict_types=1);
define('BASE_PATH', '');
function escape(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'test'; }
$checks=0; $failures=0;
function checkWidget(bool $ok, string $name): void { global $checks,$failures; $checks++; if (!$ok) { $failures++; fwrite(STDERR,"FAIL $name\n"); } }
foreach ([['SuperAdmin','',true],['Directora','',true],['Auxiliar de Sala','',false],['SuperAdmin','Auxiliar de Sala',false],['','',false]] as [$role,$preview,$expected]) {
    $user=['role'=>$role,'real_role'=>'SuperAdmin','preview_role'=>$preview];
    ob_start(); require dirname(__DIR__).'/views/layout/header.php'; require dirname(__DIR__).'/views/layout/nav.php'; $html=ob_get_clean();
    checkWidget((substr_count($html,'id="consultant-panel"')===1)===$expected, "panel $role/$preview");
    checkWidget((str_contains($html,'/public/consultant.js'))===$expected, "asset $role/$preview");
    checkWidget((str_contains($html, 'action="/consultor-asistente/consultar"') && str_contains($html, 'name="csrf" value="test"') && str_contains($html, 'data-consultant-form')) === $expected, "form and csrf $role/$preview");
}
$rules=file_get_contents(dirname(__DIR__).'/.htaccess');
$original="Options -Indexes\nRewriteEngine On\nRewriteRule ^(?:config|controllers|models|middleware|views|tests|storage|database|odd|vendor|\\.git)(?:/|$) - [F,L,NC]\nRewriteRule (^|/)\\. - [F,L]\nRewriteRule ^(?:composer\\.(?:json|lock)|phpstan\\.neon|README\\.md|.*\\.(?:sql|bak|log))$ - [F,L,NC]\nRewriteRule ^public/(?:style|kiosk-ui|assignments-ui|operational-overview|consultant)\\.css$ - [L]\nRewriteRule ^public/(?:theme|kiosk-ui|sgiel-ui|consultant)\\.js$ - [L]\nRewriteRule ^public/prototipo\\.html$ - [L]\nRewriteRule ^public/assets/.*$ - [L]\nRewriteRule ^ index.php [END,QSA]\n";
checkWidget(str_replace("\r\n","\n",$rules)===$original,'allowlist only exact additions and existing rules unchanged');
foreach (['public/consultant.css'=>true,'public/consultant.js'=>true,'public/consultant.css.map'=>false,'public/consultant/other.js'=>false,'public/other.js'=>false] as $path=>$expected) {
 $matched=(bool)preg_match('~^public/(?:style|kiosk-ui|assignments-ui|operational-overview|consultant)\\.css$~',$path)||(bool)preg_match('~^public/(?:theme|kiosk-ui|sgiel-ui|consultant)\\.js$~',$path);
 checkWidget($matched===$expected,"allowlist $path");
}
echo ($failures?'FAIL':'PASS').' '.($checks-$failures)."/$checks checks\n"; exit($failures?1:0);
