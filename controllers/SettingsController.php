<?php
declare(strict_types=1);

final class SettingsController
{
    public function __construct(private ParametroSistema $settings) {}
    public function show(): void
    {
        $settings = $this->settings->current();
        $settings['disponibilidad_horas_time'] = ParametroSistema::formatHoursAsTime($settings['disponibilidad_horas'] ?? null);
        $ollamaStatus = ParametroSistema::detectOllamaModels();
        renderView('settings/index', [
            'settings' => $settings,
            'ollamaStatus' => $ollamaStatus,
        ]);
    }
    public function save(array $user): void
    {
        if (!$this->settings->isDirector((int) $user['id_usuario'])) { http_response_code(403); echo 'Solo la Directora activa puede modificar parámetros.'; return; }
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        try {
            $rawVersion = $_POST['version'] ?? null;
            if (!is_string($rawVersion) || !preg_match('/^[1-9][0-9]{0,8}$/D', $rawVersion)) throw new InvalidArgumentException();
            $values = ParametroSistema::validate($_POST);
        } catch (InvalidArgumentException $error) {
            http_response_code(422); echo 'Parámetros inválidos. Revisá los valores y los horarios.'; return;
        }
        if (!$this->settings->save($values, (int) $rawVersion, (int) $user['id_usuario'])) {
            http_response_code(409); echo 'Los parámetros cambiaron. Recargá la página antes de guardar.'; return;
        }
        redirectTo('/configuracion');
    }
}
