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
        try {
            $values = PersonnelRegistration::validate($_POST);
            $id = $this->registration->create($values, (int)$user['id_usuario']);
        } catch (InvalidArgumentException | DomainException) {
            http_response_code(422);
            renderView('personnel/create', ['error'=>'Datos inválidos o DNI ya registrado. Revisá los campos.']);
            return;
        }
        redirectTo('/personal/ficha?id=' . $id);
    }
}
