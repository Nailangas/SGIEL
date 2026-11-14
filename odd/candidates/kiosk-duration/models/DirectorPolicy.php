<?php
declare(strict_types=1);

final class DirectorPolicy
{
    public function __construct(private PDO $db) {}

    public function isDirector(int $userId): bool
    {
        // Keep equivalent to InfantCustody until that pending unit can reuse this policy.
        $query = $this->db->prepare("SELECT id_voluntario FROM personal_voluntario WHERE id_usuario = ? AND funcion_operativa = 'Directora' AND activo = 1");
        $query->execute([$userId]);
        return (bool) $query->fetchColumn();
    }
}
