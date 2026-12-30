<?php
declare(strict_types=1);

$help="Child lifecycle date diagnostics only; no mutation, database access or inferred corrections.\nUsage: php bin/diagnose-child-lifecycle.php --input=PATH | --help\nInput: local regular JSON file, at most 1048576 bytes; exactly children, enrollments, attendance arrays of objects.\nChild: id, birth_date, admission_date; enrollment: id, child_id, enrollment_date; attendance: id, child_id, enrollment_id, attendance_date.\nExample: {\"children\":[],\"enrollments\":[],\"attendance\":[]}\nDates: YYYY-MM-DD; IDs: nonempty strings or integers. Missing or invalid values are diagnostic gaps.\nExit: 0 diagnostic completed (including findings); 2 invalid invocation or input.\n";
if ($argc===2 && $argv[1]==='--help') { echo $help; exit(0); }
if ($argc!==2 || !str_starts_with($argv[1],'--input=') || strlen($argv[1])===8) {
    fwrite(STDERR,"Invalid invocation. Use --help.\n"); exit(2);
}
$invalid=static function (): never { fwrite(STDERR,"Invalid input file or JSON structure.\n"); exit(2); };
$path=substr($argv[1],8);
if (str_contains($path,'://') || !is_file($path) || !is_readable($path)) $invalid();
$handle=@fopen($path,'rb'); if ($handle===false) $invalid();
$data=stream_get_contents($handle,1048577); fclose($handle);
if ($data===false || strlen($data)>1048576) $invalid();
try { $input=json_decode($data, false, 512, JSON_THROW_ON_ERROR); } catch (JsonException $e) { $invalid(); }
if (!is_object($input)) $invalid();
$keys=array_keys(get_object_vars($input)); sort($keys);
if ($keys!==['attendance','children','enrollments']) $invalid();
foreach (['children','enrollments','attendance'] as $key) {
    if (!is_array($input->$key)) $invalid();
    foreach ($input->$key as $row) if (!is_object($row)) $invalid();
}
// Decode associative rows only after distinguishing JSON objects from lists.
$rows=json_decode($data,true,512,JSON_THROW_ON_ERROR);
require_once __DIR__.'/../lib/Seed/ChildLifecycleDateDiagnostics.php';
$result=ChildLifecycleDateDiagnostics::diagnose($rows['children'],$rows['enrollments'],$rows['attendance']);
echo json_encode($result,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";
