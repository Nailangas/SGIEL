<?php
declare(strict_types=1);
if (($argv[1] ?? '') === 'controller-fixture') {
    class ReportIncidentSelection { public array $calls=[]; public function save(...$args): void { $this->calls[]=$args; } }
    class ReportEvidence { public array $calls=[]; public function save(...$args): void { $this->calls[]=$args; } }
    class ReportAttachment { public array $calls=[]; public function saveSelection(...$args): void { $this->calls[]=$args; } }
    function validCsrf(): bool { return $GLOBALS['csrf']; }
    function renderView(...$args): void { echo 'unexpected render'; }
    function redirectTo(string $path): void { $GLOBALS['redirect']=BASE_PATH.$path; }
    define('BASE_PATH', '/app');
    [$kind,$prefix,$csrf] = array_slice($argv, 2);
    $GLOBALS['csrf']=$csrf === 'valid'; $GLOBALS['redirect']=null;
    $_SERVER['REQUEST_URI']='/app'.$prefix.'/save?id=7'; $_GET=['id'=>'7'];
    $_POST=['incidencias'=>['2'], 'adjuntos'=>['2'], 'direct_adjuntos'=>['2'], 'report_token'=>'r', 'selection_token'=>'s', 'direct_report_token'=>'r', 'direct_selection_token'=>'s'];
    $classes=['incident'=>['ReportIncidentController','ReportIncidentSelection','save'], 'evidence'=>['ReportEvidenceController','ReportEvidence','save'], 'attachment'=>['ReportAttachmentController','ReportAttachment','select']];
    [$controller,$modelClass,$method]=$classes[$kind];
    require dirname(__DIR__).'/controllers/'.$controller.'.php';
    $model=new $modelClass(); ob_start(); (new $controller($model))->$method(['id_usuario'=>4]); $output=ob_get_clean();
    echo json_encode(['status'=>http_response_code() ?: 200,'output'=>$output,'redirect'=>$GLOBALS['redirect'],'calls'=>$model->calls]);
    exit;
}
$routes = require dirname(__DIR__) . '/config/routes.php';
$checks = 0; $failures = 0;
function checkNaming(bool $ok, string $message): void {
    global $checks, $failures;
    $checks++;
    if (!$ok) { $failures++; fwrite(STDERR, "FAIL $message\n"); }
}
foreach ($routes as $path => $methods) {
    if ($path !== '/memoria-anual' && !str_starts_with($path, '/memoria-anual/')) continue;
    $suffix = substr($path, strlen('/memoria-anual'));
    checkNaming(($routes['/secretario-redactor' . $suffix] ?? null) === $methods, "alias $suffix");
    checkNaming(($routes['/redactor-asistente' . $suffix] ?? null) === $methods, "canonical $suffix");
    foreach ($methods as $route) checkNaming($route[1] === ['SuperAdmin'], "guard $path");
}
$nav = file_get_contents(dirname(__DIR__) . '/views/layout/nav.php');
checkNaming(str_contains($nav, '/redactor-asistente'), 'canonical navigation');
checkNaming(str_contains($nav, 'Redactor Asistente'), 'writer navigation name');
checkNaming(str_contains($nav, 'Asistencia Inteligente'), 'umbrella navigation name');
foreach (['annual', 'evidence', 'incidents'] as $view) {
    $content = file_get_contents(dirname(__DIR__) . '/views/reports/' . $view . '.php');
    checkNaming(str_contains($content, '/redactor-asistente'), "canonical prefix $view");
}
foreach (['incident'=>'incidencias','evidence'=>'evidencias','attachment'=>'evidencias'] as $kind=>$suffix) {
    foreach (['/redactor-asistente','/secretario-redactor','/memoria-anual'] as $prefix) {
        foreach (['valid','invalid'] as $csrf) {
            $process=proc_open([PHP_BINARY,__FILE__,'controller-fixture', $kind,$prefix,$csrf], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
            if (!is_resource($process)) { checkNaming(false, "fixture start $kind"); continue; }
            $stdout=stream_get_contents($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $exit=proc_close($process);
            $actual=json_decode($stdout,true);
            $expected=['status'=>$csrf==='valid'?200:403,'output'=>$csrf==='valid'?'':'Solicitud inválida.','redirect'=>$csrf==='valid'?'/app'.$prefix.'/'.$suffix.'?id=7':null,'calls'=>$csrf==='valid'?[[7,4,['2'],'r','s']]:[]];
            checkNaming($exit===0 && $stderr==='' && $actual===$expected, "controller $kind $prefix $csrf: $stdout $stderr");
        }
    }
}
$attachment=file_get_contents(dirname(__DIR__).'/controllers/ReportAttachmentController.php');
preg_match_all('/redirectTo\(([^;]+)\);/', $attachment, $redirects);
checkNaming(count($redirects[1])===2 && $redirects[1][0]===$redirects[1][1], 'upload and select redirect expressions match');
$index=file_get_contents(dirname(__DIR__).'/index.php');
$matched=preg_match('/if \(([^\n]+)\) \{\s*header\(\'Permissions-Policy: geolocation=\(\), camera=\(\), microphone=\(self\), payment=\(\)\'\);\s*\}/', $index, $policy);
checkNaming($matched===1, 'extract microphone policy conditional');
if ($matched===1) {
    foreach ([null,['id_usuario'=>4]] as $user) foreach (['GET','POST'] as $method) foreach (['/','/redactor-asistente','/secretario-redactor','/memoria-anual','/redactor-asistente/evidencias','/memoria-anual/incidencias','/unrelated'] as $path) {
        $actual=eval('return ('.$policy[1].');');
        $expected=(bool)$user && $method==='GET' && in_array($path,['/redactor-asistente','/secretario-redactor','/memoria-anual'],true);
        checkNaming($actual===$expected, 'microphone policy '.json_encode([$user,$method,$path]));
    }
}
echo ($failures ? 'FAIL' : 'PASS') . ' ' . ($checks - $failures) . "/$checks checks\n";
exit($failures ? 1 : 0);
