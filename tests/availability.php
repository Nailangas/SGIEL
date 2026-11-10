<?php
declare(strict_types=1);
require dirname(__DIR__).'/models/AuxiliaryAvailability.php';
$now=new DateTimeImmutable('2026-11-10 20:00:00',new DateTimeZone('America/Argentina/Buenos_Aires'));
if(!AuxiliaryAvailability::releaseAllowed($now,'2026-11-11','08:00',12))throw new RuntimeException('Exact12h must be allowed');
if(AuxiliaryAvailability::releaseAllowed($now->modify('+1 second'),'2026-11-11','08:00',12))throw new RuntimeException('Below12h must be blocked');
if(AuxiliaryAvailability::releaseAllowed($now,'2026-11-11','08:00',13))throw new RuntimeException('Configured threshold ignored');
try{AuxiliaryAvailability::releaseAllowed($now,'2026-11-11',null,12);throw new RuntimeException('Missing time accepted');}catch(DomainException){}
foreach([['slots'=>'invalid'],['slots'=>['Lunes_Manana','Lunes_Manana']],['slots'=>['Sabado_Manana']]] as $bad){try{AuxiliaryAvailability::parse($bad);throw new RuntimeException('Malformed slots accepted');}catch(InvalidArgumentException){}}
if(AuxiliaryAvailability::parse([])!==[])throw new RuntimeException('Empty grid invalid');
echo "PASS: availability exact threshold, one-second boundary, configured policy, missing time and malformed/empty slots;8 checks\n";
