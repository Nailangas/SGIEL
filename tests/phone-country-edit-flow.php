<?php
declare(strict_types=1);

// Each controller runs in a fresh process with typed doubles, never real models or configuration.
if (isset($argv[1])) {
    final class DirectorPolicy { public function isDirector(int $id): bool { return true; } }
    final class PersonnelWebCredentials { public static function eligible(string $role): bool { return false; } }
    class EditingDouble {
        public array $stored = ['activo'=>1, 'id_usuario'=>null, 'telefono_whatsapp'=>'stored', 'telefono_region'=>'AR'];
        public int $finds = 0;
        public int $saves = 0;
        public function find(int $id): array { $this->finds++; return $this->stored; }
        public function save(int $id, array $input, int $actor): void { $this->saves++; throw new InvalidArgumentException('WhatsApp inválido'); }
        public static function fingerprint(array $row): string { return 'snapshot'; }
    }
    final class TutorEditing extends EditingDouble {}
    final class PersonnelEditing extends EditingDouble {}
    function validCsrf(): bool { return true; }
    function redirectTo(string $url): void { throw new RuntimeException('unexpected redirect'); }
    function renderView(string $view, array $data): void { $GLOBALS['rendered'] = [$view, $data]; }
    $personnel = $argv[1] !== 'tutor';
    $path = dirname(__DIR__) . '/controllers/' . ($personnel ? 'PersonnelEditingController' : 'TutorEditingController') . '.php';
    $source = file_get_contents($path);
    if (($argv[2] ?? '') === 'mutant') {
        $source = str_replace("'telefono_region',", '', $source, $replacements);
        if ($replacements !== 1) throw new RuntimeException('mutation did not apply exactly once');
    }
    eval(substr($source, 5));
    $editing = $personnel ? new PersonnelEditing() : new TutorEditing();
    $before = $editing->stored;
    $_POST = ['id'=>'1', 'dni'=>'12345678', 'nombre'=>'Test', 'apellido'=>'Example', 'telefono_whatsapp'=>'bad phone !', 'telefono_region'=>'PY', 'funcion_operativa'=>'test', 'snapshot'=>'draft'];
    if ($argv[1] === 'role') $_POST['choose_role'] = '1';
    $controller = $personnel ? new PersonnelEditingController($editing) : new TutorEditingController($editing, new DirectorPolicy());
    http_response_code(200);
    $controller->handle(['id_usuario'=>1], true);
    [$view, $data] = $GLOBALS['rendered'];
    $draft = $personnel ? $data['values'] : $data['formData'];
    echo json_encode(['status'=>http_response_code(), 'view'=>$view, 'region'=>$draft['telefono_region'] ?? null, 'phone'=>$draft['telefono_whatsapp'] ?? null, 'stored'=>$editing->stored, 'unchanged'=>$editing->stored === $before, 'finds'=>$editing->finds, 'saves'=>$editing->saves], JSON_THROW_ON_ERROR);
    exit;
}

foreach (['tutor', 'personnel', 'role'] as $case) {
    foreach (['original', 'mutant'] as $version) {
        $pipes = [];
        $process = proc_open([PHP_BINARY, __FILE__, $case, $version], [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('cannot start child');
        fclose($pipes[0]); $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $err = stream_get_contents($pipes[2]); fclose($pipes[2]); $exit = proc_close($process);
        $expected = ['status'=>$case === 'role' ? 200 : 422, 'view'=>$case === 'tutor' ? 'tutors/edit' : 'personnel/edit', 'region'=>'PY', 'phone'=>'bad phone !', 'stored'=>['activo'=>1, 'id_usuario'=>null, 'telefono_whatsapp'=>'stored', 'telefono_region'=>'AR'], 'unchanged'=>true, 'finds'=>1, 'saves'=>$case === 'role' ? 0 : 1];
        $matches = $exit === 0 && $err === '' && $out === json_encode($expected, JSON_THROW_ON_ERROR);
        if (($version === 'original' && !$matches) || ($version === 'mutant' && ($matches || $exit !== 0 || $err !== ''))) {
            fwrite(STDERR, "FAIL $case $version exit=$exit stdout=$out stderr=$err\n"); exit(1);
        }
    }
}
echo "PASS: 3 isolated controller flows and 3 region-drop mutants; no database.\n";
