<?php
declare(strict_types=1);

/**
 * Emisión, verificación y revocación de deep links JWT (HS256)
 * vinculados a `auxiliar_sala.token_deeplink_jwt` y `expiracion_jwt`.
 */
final class AuxiliaryDeepLinkService
{
    private const SECRET_KEY_NAME = 'deeplink_jwt_secret';
    private const MAX_TOKEN_LENGTH = 255;

    public function __construct(
        private PDO $db,
        private ?string $secret = null,
        private ?Closure $clock = null,
    ) {}

    private function now(): DateTimeImmutable
    {
        return $this->clock
            ? ($this->clock)()
            : new DateTimeImmutable('now', new DateTimeZone('America/Argentina/Buenos_Aires'));
    }

    private function resolveSecret(): string
    {
        if ($this->secret !== null && $this->secret !== '') {
            return $this->secret;
        }
        $envSecret = getenv('SGIEL_JWT_SECRET');
        if (is_string($envSecret) && strlen($envSecret) >= 16) {
            return $this->secret = $envSecret;
        }
        try {
            $q = $this->db->prepare('SELECT valor FROM parametro_operativo_extra WHERE clave = ?');
            $q->execute([self::SECRET_KEY_NAME]);
            $stored = $q->fetchColumn();
            if (is_string($stored) && strlen($stored) >= 32) {
                return $this->secret = $stored;
            }
            $generated = bin2hex(random_bytes(32));
            $ins = $this->db->prepare('INSERT INTO parametro_operativo_extra (clave, valor) VALUES (?, ?)');
            $ins->execute([self::SECRET_KEY_NAME, $generated]);
            return $this->secret = $generated;
        } catch (PDOException) {
            // Fallback efímero si la tabla extra no está presente en un entorno aislado.
            return $this->secret = hash('sha256', __FILE__ . PHP_VERSION);
        }
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): ?string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? null : $decoded;
    }

    /**
     * Emite y persiste un JWT compacto (<= 255 chars) para el auxiliar indicado.
     *
     * @return array{token: string, expires_at: string, id_auxiliar: int}
     */
    public function issue(int $auxiliaryId, int $ttlHours = 24): array
    {
        if ($auxiliaryId <= 0) {
            throw new InvalidArgumentException('Identificador de auxiliar inválido.');
        }
        if ($ttlHours < 1 || $ttlHours > 720) {
            throw new InvalidArgumentException('El TTL del deep link debe estar entre 1 y 720 horas.');
        }

        $q = $this->db->prepare(
            "SELECT a.id_auxiliar
             FROM auxiliar_sala a
             JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
             JOIN usuario u ON u.id_usuario = p.id_usuario
             WHERE a.id_auxiliar = ? AND p.activo = 1 AND u.activo = 1"
        );
        $q->execute([$auxiliaryId]);
        if ($q->fetchColumn() === false) {
            throw new OutOfBoundsException('El auxiliar no existe o no tiene legajo/usuario activo.');
        }

        $now = $this->now();
        $exp = $now->modify('+' . $ttlHours . ' hours');
        $header = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $payload = self::base64UrlEncode(json_encode([
            'sub' => $auxiliaryId,
            'iat' => $now->getTimestamp(),
            'exp' => $exp->getTimestamp(),
            'jti' => bin2hex(random_bytes(8)),
        ], JSON_THROW_ON_ERROR));

        $signingInput = $header . '.' . $payload;
        $signature = self::base64UrlEncode(hash_hmac('sha256', $signingInput, $this->resolveSecret(), true));
        $jwt = $signingInput . '.' . $signature;

        if (strlen($jwt) > self::MAX_TOKEN_LENGTH) {
            throw new RuntimeException('El token JWT excede el límite de almacenamiento.');
        }

        $expiresAt = $exp->format('Y-m-d H:i:s');
        $upd = $this->db->prepare(
            'UPDATE auxiliar_sala SET token_deeplink_jwt = ?, expiracion_jwt = ? WHERE id_auxiliar = ?'
        );
        $upd->execute([$jwt, $expiresAt, $auxiliaryId]);

        return [
            'token' => $jwt,
            'expires_at' => $expiresAt,
            'id_auxiliar' => $auxiliaryId,
        ];
    }

    /**
     * Valida firma, expiración y vigencia persistida en `auxiliar_sala`.
     *
     * @return array{id_auxiliar: int, id_voluntario: int, id_usuario: int, nombre: string, apellido: string, expiracion_jwt: string}|null
     */
    public function verifyAndResolve(string $token): ?array
    {
        $token = trim($token);
        if ($token === '' || strlen($token) > self::MAX_TOKEN_LENGTH) {
            return null;
        }
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$headerB64, $payloadB64, $sigB64] = $parts;
        $expectedSig = self::base64UrlEncode(
            hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $this->resolveSecret(), true)
        );
        if (!hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $headerJson = self::base64UrlDecode($headerB64);
        $payloadJson = self::base64UrlDecode($payloadB64);
        if ($headerJson === null || $payloadJson === null) {
            return null;
        }
        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);
        if (!is_array($header) || !is_array($payload) || ($header['alg'] ?? null) !== 'HS256') {
            return null;
        }

        $sub = $payload['sub'] ?? null;
        $exp = $payload['exp'] ?? null;
        if (!is_int($sub) || $sub <= 0 || !is_int($exp)) {
            return null;
        }

        $now = $this->now();
        if ($exp < $now->getTimestamp()) {
            return null;
        }

        $q = $this->db->prepare(
            "SELECT a.id_auxiliar, a.id_voluntario, a.token_deeplink_jwt, a.expiracion_jwt,
                    p.id_usuario, p.nombre, p.apellido
             FROM auxiliar_sala a
             JOIN personal_voluntario p ON p.id_voluntario = a.id_voluntario
             JOIN usuario u ON u.id_usuario = p.id_usuario
             WHERE a.id_auxiliar = ? AND p.activo = 1 AND u.activo = 1"
        );
        $q->execute([$sub]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row || !is_string($row['token_deeplink_jwt']) || !hash_equals($row['token_deeplink_jwt'], $token)) {
            return null;
        }
        if (!is_string($row['expiracion_jwt']) || $row['expiracion_jwt'] < $now->format('Y-m-d H:i:s')) {
            return null;
        }

        return [
            'id_auxiliar' => (int)$row['id_auxiliar'],
            'id_voluntario' => (int)$row['id_voluntario'],
            'id_usuario' => (int)$row['id_usuario'],
            'nombre' => (string)$row['nombre'],
            'apellido' => (string)$row['apellido'],
            'expiracion_jwt' => (string)$row['expiracion_jwt'],
        ];
    }

    public function revoke(int $auxiliaryId): void
    {
        $upd = $this->db->prepare(
            'UPDATE auxiliar_sala SET token_deeplink_jwt = NULL, expiracion_jwt = NULL WHERE id_auxiliar = ?'
        );
        $upd->execute([$auxiliaryId]);
    }
}
