<?php
declare(strict_types=1);

final class PersonnelRegistrationController
{
    public function __construct(private PersonnelRegistration $registration) {}
    public function show(): void
    {
        renderView('personnel/create', ['error'=>'']);
    }
    public function save(array $user): void
    {
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        if (isset($_POST['choose_role'])) {
            renderView('personnel/create', ['error'=>'', 'values'=>$_POST]);
            return;
        }
        try {
            $values = PersonnelRegistration::validate($_POST, true);
            $id = $this->registration->create($values, (int)$user['id_usuario']);
        } catch (InvalidArgumentException | DomainException) {
            http_response_code(422);
            renderView('personnel/create', ['error'=>'Datos inválidos o DNI ya registrado. Revisá los campos.', 'values'=>$_POST]);
            return;
        }
        redirectTo('/personal/ficha?id=' . $id);
    }
}
