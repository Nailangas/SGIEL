<?php
declare(strict_types=1);

final class PersonnelWebCredentials
{
    private const USERNAME_MAX_LENGTH = 50;
    // Preserve the existing bounded search: the base, then suffixes 2 through 9999.
    private const SUFFIX_EXCLUSIVE_LIMIT = 10000;

    public static function eligible(string $role): bool
    {
        return in_array($role, ['Directora', 'Auxiliar de Sala'], true);
    }

    public static function validate(array $input, array $person, bool $allowBlankPassword = false): array
    {
        if (!self::eligible($person['funcion_operativa'])) return [];
        foreach (['username', 'email', 'password'] as $key) {
            if (!is_string($input[$key] ?? null)) throw new InvalidArgumentException();
        }
        $username = trim($input['username']);
        if ($username === '') {
            $normalize = static function (string $value): string {
                $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', mb_strtolower($value));
                return preg_replace('/[^a-z0-9]/', '', strtolower($value === false ? '' : $value));
            };
            $username = $normalize($person['nombre']) . '.' . $normalize($person['apellido']);
        }
        $email = trim($input['email']);
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,48}[a-zA-Z0-9]$/D', $username)
            || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || (!$allowBlankPassword || $input['password'] !== '') && (strlen($input['password']) < 8 || strlen($input['password']) > 72)) throw new InvalidArgumentException();
        return ['username'=>$username, 'email'=>$email, 'password'=>$input['password']];
    }

    public static function create(PDO $db, string $role, array $credentials): int
    {
        $query = $db->prepare('SELECT id_rol FROM rol WHERE nombre_rol = ?');
        $query->execute([match ($role) {
            'Directora' => 'SuperAdmin',
            'Auxiliar de Sala' => 'Personal Pedagogico',
            default => throw new InvalidArgumentException(),
        }]);
        $roleId = $query->fetchColumn();
        if ($roleId === false) throw new DomainException();
        $base = $credentials['username'];
        $hash = password_hash($credentials['password'], PASSWORD_DEFAULT);
        for ($suffix = 1; $suffix < self::SUFFIX_EXCLUSIVE_LIMIT; ++$suffix) {
            $insert = $db->prepare('INSERT INTO usuario (id_rol,username,email,password_hash,activo,debe_cambiar_password) VALUES (?,?,?,?,1,1)');
            $tail = $suffix === 1 ? '' : (string)$suffix;
            $username = substr($base, 0, self::USERNAME_MAX_LENGTH - strlen($tail)) . $tail;
            try {
                $insert->execute([$roleId,$username,$credentials['email'],$hash]);
                return (int)$db->lastInsertId();
            } catch (PDOException $error) {
                $info = $error->errorInfo;
                $sqliteUsername = ($info[0] ?? '') === '23000' && str_contains($error->getMessage(), 'UNIQUE constraint failed: usuario.username');
                $mysqlUsername = ($info[1] ?? null) === 1062 && preg_match('/for key [\'`](?:[^\'`]*\.)?username[\'`]/i', $error->getMessage());
                if (!$sqliteUsername && !$mysqlUsername) throw $error;
            }
        }
        throw new DomainException();
    }
}
