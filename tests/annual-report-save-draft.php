<?php
declare(strict_types=1);
// Public interfaces, synthetic SQLite only; no application bootstrap or network.
$root = dirname(__DIR__);
foreach (['AnnualReportAI','DirectorPolicy','Usuario'] as $class) require "$root/models/$class.php";
require "$root/controllers/AnnualReportController.php";
final class SaveRedirect extends RuntimeException {}
function redirectTo(string $path): never { throw new SaveRedirect($path); }
function validCsrf(): bool { return ($_POST['csrf'] ?? null) === 'fixture-token'; }
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrfToken(): string { return 'fixture-token'; }
define('BASE_PATH', '');
function fixture(): PDO {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
        CREATE TABLE memoria_anual_ia (id_memoria INTEGER PRIMARY KEY AUTOINCREMENT, anio_ejercicio INTEGER, prompt_metricas_anonimas TEXT, borrador_generado_ollama TEXT, texto_final_editado TEXT, estado_documento TEXT, declaracion_revision_humana INTEGER, aprobado_por_directora INTEGER, fecha_hora_aprobacion TEXT, ruta_memoria_pdf TEXT, fecha_hora_descarte TEXT, descartado_por_directora INTEGER, motivo_descarte TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
        INSERT INTO rol VALUES (1,'Directora'),(2,'Personal Pedagogico'),(3,'SuperAdmin');
        INSERT INTO usuario VALUES (1,1,1),(2,2,1),(3,1,0),(4,3,1),(5,1,1);
        INSERT INTO personal_voluntario VALUES (1,1,'Directora',1),(2,2,'Auxiliar',1),(3,3,'Directora',1),(4,4,'Auxiliar',1),(5,5,'Directora',0);
        INSERT INTO memoria_anual_ia VALUES (7,2026,'prompt original','IA original','edición anterior','Borrador Preliminar',0,42,'2025-01-01','ruta original','fecha previa',43,'motivo previo')");
    return $db;
}
function stored(PDO $db): string {
    $data=[];
    foreach (['rol','usuario','personal_voluntario','memoria_anual_ia','log_auditoria','sqlite_sequence'] as $t) $data[$t]=$db->query("SELECT * FROM $t ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
    return serialize($data);
}
function post(PDO $db, array $changes=[], int $actor=1): array {
    $_SESSION=[];
    $_POST=array_replace(['csrf'=>'fixture-token','anio'=>'2026','id_memoria'=>'7','snapshot'=>AnnualReportAI::discardSnapshot((new AnnualReportAI($db))->getReport(2026)), 'texto_final'=>"  Corrección <script>privada</script>\n\n "],$changes);
    http_response_code(200); ob_start(); $loc='';
    try { (new AnnualReportController(new AnnualReportAI($db),$db))->saveDraft(['id_usuario'=>$actor,'role'=>'SuperAdmin']); }
    catch (SaveRedirect $e) { $loc=$e->getMessage(); }
    finally { $body=ob_get_clean(); }
    return [http_response_code(),$body,$loc,$_SESSION];
}
$checks=0;
function check(bool $ok,string $label): void { global $checks; ++$checks; if (!$ok) throw new RuntimeException($label); }
function view(array $report, bool $canDiscard=true): string {
    $year=2026; $metrics=['infantes_matriculados'=>0,'horas_voluntarias'=>0,'raciones_comedor'=>0,'raciones_especiales'=>0]; $error=$success='';
    ob_start(); require dirname(__DIR__).'/views/reports/annual.php'; return ob_get_clean();
}
try {
    $db=fixture(); $model=new AnnualReportAI($db); $before=$model->getReport(2026);
    $r=post($db);
    check($r===[200,'','/memoria-anual?anio=2026',['rep_success'=>'Borrador de memoria anual 2026 guardado sin aprobar.']], 'exact save response without declaration');
    $after=$model->getReport(2026); $expected=$before; $expected['texto_final_editado']=$_POST['texto_final'];
    check($after===$expected,'only edited text changes, exact whitespace and metadata preserved');
    $audit=$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC);
    check($audit===[['id_log'=>1,'id_usuario'=>1,'accion'=>'Guardar Borrador Memoria Anual','tabla_afectada'=>'memoria_anual_ia','id_registro_afectado'=>7,'detalle_cambio'=>'Memoria anual 2026: edición de borrador guardada sin aprobación.','ip_origen'=>'127.0.0.1']], 'exact single sanitized audit');
    $before=stored($db); $text=$after['texto_final_editado']; $r=post($db,['texto_final'=>$text]);
    check($r===[200,'','/memoria-anual?anio=2026',['rep_success'=>'Borrador de memoria anual 2026 guardado sin aprobar.']] && stored($db)===$before && !$db->inTransaction(),'no-op no audit or counters');
    $cases=[
        [['csrf'=>'bad'],1,403,'Solicitud inválida.',null],
        [['texto_final'=>'  '],1,200,'','El texto de la memoria debe ser UTF-8 válido y no puede estar vacío.'],
        [['texto_final'=>[]],1,200,'','El texto de la memoria debe ser UTF-8 válido y no puede estar vacío.'],
        [['texto_final'=>null],1,200,'','El texto de la memoria debe ser UTF-8 válido y no puede estar vacío.'],
        [['texto_final'=>"\xFF"],1,200,'','El texto de la memoria debe ser UTF-8 válido y no puede estar vacío.'],
        [['id_memoria'=>999],1,200,'','El borrador cambió o no está disponible para guardar.'],
        [['anio'=>2027],1,200,'','El borrador cambió o no está disponible para guardar.'],
        [['snapshot'=>'obsolete'],1,200,'','El borrador cambió o no está disponible para guardar.'],
    ];
    foreach ([0,2,3,4,5] as $actor) $cases[]=[[],$actor,200,'','Solo Dirección activa puede guardar borradores.'];
    foreach ($cases as [$input,$actor,$code,$body,$error]) {
        $db=fixture(); $before=stored($db); $r=post($db,$input,$actor);
        check($r===[$code,$body,$code===403?'':'/memoria-anual?anio='.(is_scalar($input['anio']??null)?$input['anio']:2026),$error===null?[]:['rep_error'=>$error]],'exact rejection response');
        check(stored($db)===$before && !$db->inTransaction(),'rejection preserves rows/counters');
    }
    foreach (['Aprobado Oficial','Descartado','En Cola Asincrona'] as $state) {
        $db=fixture(); $db->prepare('UPDATE memoria_anual_ia SET estado_documento=?')->execute([$state]); $before=stored($db);
        check(post($db)===[200,'','/memoria-anual?anio=2026',['rep_error'=>'El borrador cambió o no está disponible para guardar.']] && stored($db)===$before && !$db->inTransaction(),'reject state '.$state);
        check(!str_contains(view((new AnnualReportAI($db))->getReport(2026)),'/memoria-anual/guardar'),'no save form for '.$state);
    }
    foreach (['audit','cas'] as $failure) {
        $db=fixture();
        $db->exec($failure==='audit'?"CREATE TRIGGER fail BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'private database detail'); END":"CREATE TRIGGER fail BEFORE UPDATE ON memoria_anual_ia BEGIN SELECT RAISE(IGNORE); END");
        $before=stored($db); $error=$failure==='audit'?'No se pudo guardar el borrador. Intentá nuevamente.':'El borrador cambió o no está disponible para guardar.';
        check(post($db)===[200,'','/memoria-anual?anio=2026',['rep_error'=>$error]] && stored($db)===$before && !$db->inTransaction(),'rollback '.$failure);
    }
    $db=fixture(); $model=new AnnualReportAI($db);
    $model->saveDraft(7,2026,'direct save',AnnualReportAI::discardSnapshot($model->getReport(2026)),1);
    check($model->getReport(2026)['texto_final_editado']==='direct save','public model signature');
    $html=view($model->getReport(2026));
    preg_match('~<form[^>]*action="/memoria-anual/guardar"[^>]*>(.*?)</form>~s',$html,$form);
    check(isset($form[1]) && str_contains($form[1],'name="csrf"') && str_contains($form[1],'name="snapshot"') && !str_contains($form[1],'declaracion_revision_humana'),'save separate from declaration');
    post($db); $html=view($model->getReport(2026));
    check(str_contains($html,escape($_POST['texto_final'])) && !str_contains($html,'<script>privada</script>'),'stored reload escapes exact text');
    check(!str_contains(view($model->getReport(2026),false),'/memoria-anual/guardar'),'save hidden without director policy');
    // Preserve legacy empty-string fallback in both real forms, not just null.
    $legacy=$model->getReport(2026);
    $legacy['texto_final_editado']='';
    $legacy['borrador_generado_ollama']="IA <script>original</script> & respaldo\n";
    foreach ([''=>$legacy['borrador_generado_ollama'], "  Edición <b>guardada</b> & vigente\n"=>"  Edición <b>guardada</b> & vigente\n"] as $edited=>$expectedText) {
        $legacy['texto_final_editado']=$edited;
        $html=view($legacy);
        foreach (['guardar','aprobar'] as $action) {
            preg_match('~<form[^>]*action="/memoria-anual/'.$action.'"[^>]*>(.*?)</form>~s',$html,$renderedForm);
            if ($action==='guardar') {
                preg_match('~<input[^>]*name="texto_final"[^>]*value="([^"]*)"~s',$renderedForm[1]??'', $fieldMatch);
            } else {
                preg_match('~<textarea[^>]*name="texto_final"[^>]*>(.*?)</textarea>~s',$renderedForm[1]??'', $fieldMatch);
            }
            check(isset($fieldMatch[1]) && $fieldMatch[1]===escape($expectedText),'legacy fallback / nonempty edited text escaped in '.$action);
        }
    }
    $model->approve(2026,'official',1,true);
    check($model->getReport(2026)['estado_documento']==='Aprobado Oficial','prior approval preserved');
    $db=fixture(); $model=new AnnualReportAI($db); $model->discard(7,2026,1,'review',AnnualReportAI::discardSnapshot($model->getReport(2026)));
    check($model->getReport(2026)['estado_documento']==='Descartado','prior discard preserved');
    foreach ([0,2,3,4,5] as $actor) {
        $db=fixture(); $model=new AnnualReportAI($db); $before=stored($db);
        try { $model->discard(7,2026,$actor,'review',AnnualReportAI::discardSnapshot($model->getReport(2026))); throw new RuntimeException('discard actor accepted'); }
        catch (DomainException $e) { check($e->getMessage()==='Solo Dirección activa puede descartar borradores.' && stored($db)===$before && !$db->inTransaction(),'shared actor lock preserves discard rejection'); }
    }
    $routes=require "$root/config/routes.php";
    check($routes['/memoria-anual/guardar']===['POST'=>['annualReportSaveDraft',['SuperAdmin']]],'POST SuperAdmin route');
    check(str_contains(file_get_contents("$root/index.php"),"'annualReportSaveDraft' => (new AnnualReportController(new AnnualReportAI(\$db), \$db))->saveDraft(\$user)"),'real dispatcher');
    echo "OK $checks assertions; isolated CU53 public interfaces.\n";
} catch (Throwable $e) { fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n"); exit(1); }
