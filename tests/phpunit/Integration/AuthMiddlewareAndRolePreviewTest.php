<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/middleware/RolePreview.php';

use PHPUnit\Framework\TestCase;

final class AuthMiddlewareAndRolePreviewTest extends TestCase
{
    private function createSchema(): PDO
    {
        $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec("
            CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT);
            INSERT INTO rol VALUES (1, 'SuperAdmin'), (2, 'Personal Pedagogico');
            CREATE TABLE usuario (
                id_usuario INTEGER PRIMARY KEY,
                id_rol INTEGER,
                username TEXT,
                password_hash TEXT,
                debe_cambiar_password INTEGER,
                activo INTEGER
            );
            CREATE TABLE personal_voluntario (
                id_voluntario INTEGER PRIMARY KEY,
                id_usuario INTEGER,
                funcion_operativa TEXT,
                activo INTEGER
            );
        ");

        $hash = password_hash('SecretPassword123', PASSWORD_DEFAULT);
        $stmt = $db->prepare('INSERT INTO usuario VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([1, 1, 'directora', $hash, 0, 1]);
        $stmt->execute([2, 2, 'auxiliar', $hash, 0, 1]);

        $db->exec("INSERT INTO personal_voluntario VALUES (1, 1, 'Directora', 1), (2, 2, 'Auxiliar de Sala', 1)");
        return $db;
    }

    public function testRolePreviewEligibilityActivationAndRoutePermissions(): void
    {
        $db = $this->createSchema();
        $users = new Usuario($db);
        $director = $users->byId(1);
        $auxiliar = $users->byId(2);

        $preview = new RolePreview(new DirectorPolicy($db));
        $this->assertTrue($preview->eligible($director));
        $this->assertFalse($preview->eligible($auxiliar));

        $_SESSION = [];
        $this->assertFalse($preview->active($director));

        $_SESSION['role_preview'] = [
            'id' => 1,
            'binding' => hash('sha256', $director['password_hash']),
        ];
        $this->assertTrue($preview->active($director));

        $effective = $preview->effectiveUser($director);
        $this->assertSame('SuperAdmin', $effective['real_role']);
        $this->assertSame('Personal Pedagogico', $effective['role']);
        $this->assertSame('Auxiliar de Sala', $effective['preview_role']);

        $this->assertTrue($preview->permits('/asistencia', 'GET'));
        $this->assertTrue($preview->permits('/asistencia/guardar', 'POST'));
        $this->assertFalse($preview->permits('/seguros', 'POST'));

        // Invalid binding clears role_preview session key.
        $_SESSION['role_preview'] = ['id' => 1, 'binding' => 'wrong-binding'];
        $this->assertFalse($preview->active($director));
        $this->assertArrayNotHasKey('role_preview', $_SESSION);
    }

    public function testAuthMiddlewareAuthenticatesAndAppliesRolePreview(): void
    {
        $db = $this->createSchema();
        $users = new Usuario($db);
        $director = $users->byId(1);
        $preview = new RolePreview(new DirectorPolicy($db));
        $auth = new AuthMiddleware($users, $preview);

        $_SESSION = [
            'user_id' => 1,
            'password_binding' => hash('sha256', $director['password_hash']),
        ];

        $resolved = $auth->requireUser(['SuperAdmin']);
        $this->assertSame(1, (int)$resolved['id_usuario']);
        $this->assertSame('SuperAdmin', $resolved['role']);

        // With active role preview on a permitted route, effective role becomes Personal Pedagogico.
        $_SESSION['role_preview'] = [
            'id' => 1,
            'binding' => hash('sha256', $director['password_hash']),
        ];
        $_SERVER['REQUEST_URI'] = '/asistencia';
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $previewed = $auth->requireUser(['Personal Pedagogico']);
        $this->assertSame('Personal Pedagogico', $previewed['role']);
        $this->assertSame('SuperAdmin', $previewed['real_role']);

        $_SESSION = [];
        unset($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
    }
}
