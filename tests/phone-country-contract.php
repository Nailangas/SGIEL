<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/models/WhatsAppContact.php';
require dirname(__DIR__) . '/models/PersonalVoluntario.php';
require dirname(__DIR__) . '/models/TutorRegistry.php';
require dirname(__DIR__) . '/models/PersonnelRegistration.php';

$cases = [
    ['011 15 2345-6789', 'AR', '+5491123456789'],
    ['+54 9 11 2345-6789', 'PY', '+5491123456789'],
    ['+595 981 123456', 'AR', '+595981123456'],
    ['0981 123456', 'PY', '+595981123456'],
    ['+44 20 7946 0018', 'AR', '+442079460018'],
    ['123', 'AR', null],
    ['+54 9 11 2345-6789 ext. 123', 'AR', null],
    ['', 'AR', null],
    ['+44 20 7946 0018', '+44', null],
];
foreach ($cases as [$input, $region, $expected]) {
    if (WhatsAppContact::normalize($input, $region) !== $expected) {
        fwrite(STDERR, "FAIL: country normalization\n"); exit(1);
    }
}
$tutor = ['dni'=>'12345678', 'nombre'=>'Prueba', 'apellido'=>'Ejemplo', 'parentesco'=>'Tutor', 'telefono_whatsapp'=>'0981 123456', 'domicilio_barrio'=>'Ejemplo', 'email'=>'test@example.org', 'telefono_region'=>'PY'];
$person = ['dni'=>'12345678', 'nombre'=>'Prueba', 'apellido'=>'Ejemplo', 'telefono_whatsapp'=>'0981 123456', 'funcion_operativa'=>'Cocina y Comedor', 'valor_hora'=>'100', 'pin'=>'0000', 'telefono_region'=>'PY'];
foreach ([[$tutor, TutorRegistry::class], [$person, PersonnelRegistration::class]] as [$input, $class]) {
    $values = $class::validate($input);
    if ($values['telefono_whatsapp'] !== '+595981123456') { fwrite(STDERR, "FAIL: model canonical phone\n"); exit(1); }
    foreach (['+44', 'XX'] as $badRegion) {
        $bad = $input; $bad['telefono_region'] = $badRegion;
        try { $class::validate($bad); fwrite(STDERR, "FAIL: model region rejection\n"); exit(1); } catch (InvalidArgumentException) {}
    }
    $bad = $input; $bad['telefono_whatsapp'] = '';
    try { $class::validate($bad); fwrite(STDERR, "FAIL: required phone\n"); exit(1); } catch (InvalidArgumentException) {}
    unset($input['telefono_region']); $input['telefono_whatsapp'] = '+44 20 7946 0018';
    if ($class::validate($input)['telefono_whatsapp'] !== '+442079460018') { fwrite(STDERR, "FAIL: legacy international phone\n"); exit(1); }
}
foreach (['views/tutors/create.php', 'views/tutors/edit.php', 'views/personnel/create.php', 'views/personnel/edit.php', 'views/personnel/index.php'] as $file) {
    $contents = file_get_contents(dirname(__DIR__) . '/' . $file);
    if (!str_contains($contents, 'phone-country.php') || !str_contains($contents, 'aria-describedby')) {
        fwrite(STDERR, "FAIL: country form contract $file\n"); exit(1);
    }
}
$partial = file_get_contents(dirname(__DIR__) . '/views/personnel/phone-country.php');
if (!str_contains($partial, 'name="telefono_region"') || !str_contains($partial, 'value="PY"')) {
    fwrite(STDERR, "FAIL: country selector\n"); exit(1);
}
foreach (['controllers/TutorEditingController.php', 'controllers/PersonnelEditingController.php'] as $file) {
    if (!str_contains(file_get_contents(dirname(__DIR__) . '/' . $file), "'telefono_region'")) {
        fwrite(STDERR, "FAIL: rejected edit country draft $file\n"); exit(1);
    }
}
echo "PASS: country phone contract; no network or database access.\n";
