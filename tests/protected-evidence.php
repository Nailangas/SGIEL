<?php
declare(strict_types=1);
require dirname(__DIR__) . '/models/ProtectedEvidence.php';
function check(bool $ok, string $name): void { if (!$ok) throw new RuntimeException("FAIL $name"); echo "PASS $name\n"; }
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("PRAGMA foreign_keys=ON;
CREATE TABLE rol (id_rol INTEGER PRIMARY KEY,nombre_rol TEXT);
CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY,id_rol INTEGER REFERENCES rol,activo INTEGER);
CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY);
CREATE TABLE insurance_policy_attachment (id INTEGER PRIMARY KEY AUTOINCREMENT,policy_id INTEGER REFERENCES poliza_seguro,actor_id INTEGER REFERENCES usuario,filename TEXT,mime TEXT,payload BLOB,created_at TEXT);
CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT,id_usuario INTEGER,accion TEXT,tabla_afectada TEXT,id_registro_afectado INTEGER,detalle_cambio TEXT,ip_origen TEXT);
CREATE TRIGGER immutable_update BEFORE UPDATE ON insurance_policy_attachment BEGIN SELECT RAISE(ABORT,'immutable'); END;
CREATE TRIGGER immutable_delete BEFORE DELETE ON insurance_policy_attachment BEGIN SELECT RAISE(ABORT,'immutable'); END;
INSERT INTO rol VALUES (1,'SuperAdmin'),(2,'Other'); INSERT INTO usuario VALUES (1,1,1),(2,2,1),(3,1,0); INSERT INTO poliza_seguro VALUES (1),(2);");
$model = new ProtectedEvidence($db);
$pdf = "%PDF-1.4\nSynthetic evidence\n%%EOF";
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII=', true);
$jpg = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABAP/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPxB//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPxB//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxB//9k=', true);
// Rewrite only headers; fixtures are not fully decodable at the declared dimensions.
function dimensions(string $bytes, int $w, int $h, bool $png): string {
    if ($png) {
        $bytes=substr_replace($bytes,pack('NN',$w,$h),16,8);
        return substr_replace($bytes,pack('N',crc32(substr($bytes,12,17))),29,4);
    }
    $pos=strpos($bytes,"\xff\xc0");
    if ($pos===false) throw new RuntimeException('Missing JPEG SOF');
    return substr_replace($bytes,pack('nn',$h,$w),$pos+5,4);
}
foreach ([[$png,true,'png'],[$jpg,false,'jpg']] as [$fixture,$isPng,$ext]) {
    foreach ([[12000,1],[8000,8000],[1,12000]] as [$w,$h]) check(EvidenceUpload::validate('x.'.$ext,dimensions($fixture,$w,$h,$isPng))==='image/'.($isPng?'png':'jpeg'), "image boundary $ext $w x $h");
    foreach ([[12001,1],[1,12001],[7262,8813],[8001,8000],[12000,12000]] as [$w,$h]) {
        $bytes=dimensions($fixture,$w,$h,$isPng); $before=snapshot($db); $e=null;
        try { $model->store(1,1,'x.'.$ext,$bytes); } catch (Throwable $x) { $e=$x; }
        check($e instanceof InvalidArgumentException && $e->getMessage()==='La imagen supera el límite de 12000 píxeles por lado o 64000000 píxeles.' && snapshot($db)===$before && !$db->inTransaction(), "image limit $ext $w x $h");
    }
}
function snapshot(PDO $db): array { $v=[]; foreach (['insurance_policy_attachment','log_auditoria','sqlite_sequence'] as $t) $v[]=$db->query("SELECT * FROM $t")->fetchAll(PDO::FETCH_ASSOC); return $v; }
function reject(PDO $db, callable $f, string $class): void { $before=snapshot($db); $e=null; try { $f(); } catch (Throwable $x) { $e=$x; } check($e instanceof $class && snapshot($db)===$before && !$db->inTransaction(), 'rejection '.$class); }
foreach ([['bad.png',substr($png,0,20)],['bad.jpg',substr($jpg,0,12)],['bad.jpg',$png],['bad.png',$jpg]] as [$name,$bytes]) reject($db,fn()=>$model->store(1,1,$name,$bytes),InvalidArgumentException::class);
foreach ([2,3,999] as $actor) reject($db,fn()=>$model->store(1,$actor,'a.pdf',$pdf),UnexpectedValueException::class);
reject($db,fn()=>$model->store(99,1,'a.pdf',$pdf),OutOfBoundsException::class);
foreach ([['a.pdf',''],['a.pdf',str_repeat('x',5242881)],['a.pdf','<html>bad</html>'],['a.svg','<svg></svg>'],['a.jpg',$pdf],['../a.pdf',$pdf],["a\r\n.pdf",$pdf],[str_repeat('a',252).'.pdf',$pdf],['a.png',"\x89PNG\r\n\x1a\ninvalid"],['a.jpg',"\xff\xd8\xffinvalid"],['a.pdf',"%PDF-invalid"]] as [$name,$bytes]) reject($db,fn()=>$model->store(1,1,$name,$bytes),InvalidArgumentException::class);
foreach ([['e.pdf',$pdf,'application/pdf'],['e.png',$png,'image/png'],['e.jpg',$jpg,'image/jpeg']] as [$name,$bytes,$mime]) {
    $id=$model->store(1,1,$name,$bytes); $row=$model->get(1,1,$id);
    check($row['filename']===$name && $row['mime']===$mime && $row['payload']===$bytes && (int)$row['policy_id']===1 && (int)$row['actor_id']===1,'exact roundtrip '.$mime);
}
foreach ([2,3,999] as $actor) reject($db,fn()=>$model->get(1,$actor,1),UnexpectedValueException::class);
reject($db,fn()=>$model->get(99,1,1),OutOfBoundsException::class);
reject($db,fn()=>$model->get(1,1,999),OutOfBoundsException::class);
$audit=$db->query('SELECT * FROM log_auditoria')->fetchAll(PDO::FETCH_ASSOC);
check(count($audit)===3 && !str_contains(json_encode($audit), 'Synthetic evidence') && !str_contains(json_encode($audit), 'e.pdf'), 'audit excludes contents and filename');
for ($i=3;$i<15;$i++) $model->store(1,1,'e.pdf',$pdf);
reject($db,fn()=>$model->store(1,1,'e.pdf',$pdf),OverflowException::class);
check(count($db->query('SELECT id FROM insurance_policy_attachment WHERE policy_id=1')->fetchAll())===15,'fifteen per policy');
$boundary=$pdf.str_repeat(' ',5242880-strlen($pdf));
$other=$model->store(2,1,'other.pdf',$boundary);
check($model->get(2,1,$other)['payload']===$boundary,'5 MiB accepted');
reject($db,fn()=>$model->get(1,1,$other),OutOfBoundsException::class);
reject($db,fn()=>$model->get(2,1,1),OutOfBoundsException::class);
foreach (['UPDATE insurance_policy_attachment SET filename=\'changed.pdf\' WHERE id=1','DELETE FROM insurance_policy_attachment WHERE id=1'] as $sql) reject($db,fn()=>$db->exec($sql),PDOException::class);
$db->beginTransaction(); $db->exec("INSERT INTO poliza_seguro VALUES (3)");
$before=snapshot($db); $error=null; try { $model->store(3,1,'e.pdf',$pdf); } catch (Throwable $e) { $error=$e; }
check($error instanceof LogicException && $db->inTransaction() && snapshot($db)===$before && (int)$db->query('SELECT COUNT(*) FROM poliza_seguro WHERE id_poliza=3')->fetchColumn()===1,'nested transaction preserved');
$db->rollBack();
$db->exec("CREATE TRIGGER fail_audit BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(ABORT,'injected'); END");
reject($db,fn()=>$model->store(2,1,'e.pdf',$pdf),PDOException::class);
