<?php
declare(strict_types=1);
define('BASE_PATH','');
function csrfToken(): string { return 'test-token'; }
function escape($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
require dirname(__DIR__).'/vendor/autoload.php';
require dirname(__DIR__).'/models/PersonalVoluntario.php';
require dirname(__DIR__).'/models/WhatsAppContact.php';
$user=['role'=>'SuperAdmin','real_role'=>'SuperAdmin','can_preview_role'=>true];
$detail=false;$filters=['dia'=>'Lunes','turno'=>'Tarde'];$page=1;$per_page=10;
$_GET=['q'=>'alice','funcion'=>'Auxiliar de Sala','turno'=>'Tarde','dia'=>'Lunes','pagina'=>'2','otro'=>'x'];
$base=['dni'=>'12345678','nombre'=>'Alice','apellido'=>'Ejemplo','funcion_operativa'=>'Auxiliar de Sala','telefono_whatsapp'=>'','asignaciones'=>'','activo'=>1,'valor_hora'=>0];
$result=['total'=>2,'limit'=>10,'rows'=>[array_merge($base,['id_voluntario'=>1,'disponibilidad'=>'Lunes Manana, Lunes Tarde, Miercoles Tarde']),array_merge($base,['id_voluntario'=>2,'disponibilidad'=>''])]];
ob_start();require dirname(__DIR__).'/views/personnel/index.php';$html=ob_get_clean();
$dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$html);$xp=new DOMXPath($dom);$n=0;
function check(bool $ok,string $name):void {global $n;if(!$ok){fwrite(STDERR,"FAIL: $name\n");exit(1);}++$n;echo "PASS: $name\n";}
$rows=$xp->query('//tr[@data-personnel-row]');check($rows->length===2,'two rendered rows');
check($xp->query('.//*[contains(concat(" ",normalize-space(@class)," ")," personnel-availability__day ")]', $rows->item(0))->length===5,'five day pills');
check(str_contains($rows->item(0)->textContent,'M·T') && str_contains($rows->item(0)->textContent,'X'),'both shifts and Wednesday');
check($xp->query('.//*[@title="Lunes: Mañana y Tarde"]',$rows->item(0))->length===1,'full availability title');
check(str_contains($rows->item(1)->textContent,'No cargada'),'empty availability');
$links=$xp->query('//nav[@aria-label="Filtrar por día"]/a');check($links->length===6,'six day links');
foreach($links as $link){parse_str((string)parse_url($link->getAttribute('href'),PHP_URL_QUERY),$q);check(($q['q']??'')==='alice' && ($q['funcion']??'')==='Auxiliar de Sala' && ($q['turno']??'')==='Tarde' && ($q['otro']??'')==='x' && !isset($q['pagina']), 'filters retained '.$link->textContent);if(trim($link->textContent)==='Todos')check(!isset($q['dia']),'all clears day');}
check($xp->query('.//a[contains(@class,"btn-personnel-ficha") and .//i[contains(@class,"fa-eye")]]',$rows->item(0))->length===1,'eye ficha');
check($xp->query('.//a[@title="Editar datos" and @href="/personal/editar?id=1"]',$rows->item(0))->length===1,'edit action');
check($xp->query('.//a[@title="Dar de baja" and @href="/personal/baja?id=1"]',$rows->item(0))->length===1,'deactivate action');
$btn=$xp->query('.//a[contains(@class,"btn-personnel-ficha")]',$rows->item(0))->item(0);$payload=json_decode($btn->getAttribute('data-personnel-payload'),true);check(isset($payload['availability_html']) && str_contains($payload['availability_html'],'M·T') && ($payload['web_eligible']??false),'modal payload same calendar and eligibility');
$persJs = file_get_contents(dirname(__DIR__) . '/public/personnel-ui.js');
check(str_contains($html . $persJs,'ficha-btn-pin') && str_contains($html . $persJs,'Restablecer cuenta web') && str_contains($html . $persJs,'Editar datos'),'modal controls retained');
foreach (['Domingo Manana', 'Lunes Noche', ' , , ', '<script>alert(1)</script>'] as $invalid) {
    check(personnelAvailabilityPills($invalid) === '<span class="badge personnel-availability-empty">No cargada</span>', 'invalid availability is empty: '.$invalid);
}
$mixed=personnelAvailabilityPills('Domingo Manana, Lunes Manana, Lunes Tarde, Martes Tarde, Miercoles Manana, Lunes Noche');
check(str_contains($mixed,'title="Lunes: Mañana y Tarde"') && str_contains($mixed,'<small>M·T</small>') && str_contains($mixed,'title="Martes: Tarde"') && str_contains($mixed,'<small>T</small>') && str_contains($mixed,'title="Miércoles: Mañana"') && str_contains($mixed,'<small>M</small>') && substr_count($mixed,'personnel-availability__day')===5, 'mixed availability retains valid pairs and titles');
$source=file_get_contents(dirname(__DIR__).'/views/personnel/index.php');
$tableSection = substr($source, (int) strpos($source, "foreach(\$result['rows']"));
check(substr_count($tableSection,'PersonnelWebCredentials::eligible(')===1, 'eligibility computed once per row');
echo "CHECKS $n FAILURES 0\n";
