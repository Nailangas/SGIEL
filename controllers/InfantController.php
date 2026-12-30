<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/AdminAccessPolicy.php';

final class InfantController
{
    public function __construct(private InfantRegistry $model, private PDO $db) {}

    public function registrationTemplatePdf(): void
    {
        $attachment = ($_GET['inline'] ?? '') !== '1';
        renderPdf('infants/pdf_registration_template', [], 'plantilla_inscripcion_infantes.pdf', 'portrait', $attachment, true);
    }

    public function exportPdf(array $user): void
    {
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin((int)$user['id_usuario'])) {
            require_once __DIR__ . '/../middleware/AuthMiddleware.php'; AuthMiddleware::renderAccessDenied(); return;
        }
        $orden = is_string($_GET['orden'] ?? null) && in_array($_GET['orden'], ['nombre', 'dni'], true) ? $_GET['orden'] : '';
        $dir = is_string($_GET['dir'] ?? null) && in_array(strtolower($_GET['dir']), ['asc', 'desc'], true) ? strtolower($_GET['dir']) : '';
        $filters = [
            'dni' => array_key_exists('dni', $_GET) ? $_GET['dni'] : '',
            'nombre' => $_GET['nombre'] ?? '',
            'dni_tutor' => array_key_exists('dni_tutor', $_GET) ? $_GET['dni_tutor'] : '',
            'apellido_tutor' => $_GET['apellido_tutor'] ?? '',
            'id_espacio' => $_GET['id_espacio'] ?? '',
            'sin_sala' => $_GET['sin_sala'] ?? '',
            'turno' => $_GET['turno'] ?? '',
            'estado' => $_GET['estado'] ?? '',
            'orden' => $orden,
            'dir' => $dir,
        ];
        try {
            $result = $this->model->search($filters, 1, 1001);
        } catch (InvalidArgumentException $e) {
            http_response_code(422); echo escape($e->getMessage()); return;
        }
        if ($result['total'] > 1000 || count($result['rows']) > 1000) {
            http_response_code(413);
            echo 'Demasiados resultados. Aplicá filtros para exportar hasta 1000 registros.';
            return;
        }
        $filename = 'nomina_infantes_' . date('Ymd_His') . '.pdf';
        $attachment = ($_GET['inline'] ?? '') !== '1';
        renderPdf('infants/pdf_list', ['result' => $result, 'filters' => $filters], $filename, 'portrait', $attachment, true);
    }

    public function fichaPdf(): void
    {
        $raw = $_GET['id'] ?? null;
        $id = is_string($raw) ? filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($id === false) {
            http_response_code(400);
            echo 'Identificador inválido.';
            return;
        }
        $stmt = $this->db->prepare(
            "SELECT i.*, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido, t.dni AS tutor_dni,
                    t.parentesco AS tutor_parentesco, t.telefono_whatsapp AS tutor_telefono,
                    t.domicilio_barrio AS tutor_domicilio, t.email AS tutor_email,
                    e.nombre_espacio, e.turno,
                    fm.id_ficha, NULL AS obra_social, fm.grupo_sanguineo, NULL AS observaciones_medicas
             FROM infante i
             JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
             LEFT JOIN matricula m ON m.id_infante = i.id_infante AND m.estado_matricula = 'Vigente'
             LEFT JOIN espacio_formativo e ON e.id_espacio = m.id_espacio
             LEFT JOIN ficha_medica fm ON fm.id_infante = i.id_infante
             WHERE i.id_infante = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $dossier = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$dossier) {
            http_response_code(404);
            echo 'Infante no encontrado.';
            return;
        }
        $dob = trim((string)($dossier['fecha_nacimiento'] ?? ''));
        if ($dob !== '' && $dob !== '0000-00-00') {
            try {
                $dossier['edad'] = (new DateTimeImmutable($dob))->diff(new DateTimeImmutable('today'))->y;
            } catch (Throwable $e) {
                error_log('SGIEL InfantController dob parse: ' . $e->getMessage());
            }
        }
        $dossier['alergias'] = [];
        $dossier['tiene_apto'] = false;
        $dossier['tiene_vacunas'] = false;
        if (!empty($dossier['id_ficha'])) {
            $idFicha = (int)$dossier['id_ficha'];
            try {
                $qa = $this->db->prepare("SELECT alergeno FROM alergia_infante WHERE id_ficha = ? AND activa = 1");
                $qa->execute([$idFicha]);
                $dossier['alergias'] = $qa->fetchAll(PDO::FETCH_COLUMN) ?: [];
                $qap = $this->db->prepare("SELECT COUNT(*) FROM apto_fisico WHERE id_ficha = ?");
                $qap->execute([$idFicha]);
                $dossier['tiene_apto'] = ((int)$qap->fetchColumn()) > 0;
                $qva = $this->db->prepare("SELECT COUNT(*) FROM vacuna_infante WHERE id_ficha = ?");
                $qva->execute([$idFicha]);
                $dossier['tiene_vacunas'] = ((int)$qva->fetchColumn()) > 0;
            } catch (Throwable $e) {
                error_log('SGIEL InfantController medical summary: ' . $e->getMessage());
            }
        }
        $attachment = ($_GET['inline'] ?? '') !== '1';
        $filename = 'ficha_infante_' . preg_replace('/[^0-9A-Za-z_-]/', '', (string)($dossier['dni'] ?? $id)) . '.pdf';
        renderPdf('infants/pdf_registration_template', ['dossier' => $dossier], $filename, 'portrait', $attachment, true);
    }

    public function search(array $user): void
    {
        $orden = is_string($_GET['orden'] ?? null) && in_array($_GET['orden'], ['nombre', 'dni'], true) ? $_GET['orden'] : '';
        $dir = is_string($_GET['dir'] ?? null) && in_array(strtolower($_GET['dir']), ['asc', 'desc'], true) ? strtolower($_GET['dir']) : '';
        $filters = [
            'dni' => array_key_exists('dni', $_GET) ? $_GET['dni'] : '',
            'nombre' => $_GET['nombre'] ?? '',
            'dni_tutor' => array_key_exists('dni_tutor', $_GET) ? $_GET['dni_tutor'] : '',
            'apellido_tutor' => $_GET['apellido_tutor'] ?? '',
            'id_espacio' => $_GET['id_espacio'] ?? '',
            'sin_sala' => $_GET['sin_sala'] ?? '',
            'turno' => $_GET['turno'] ?? '',
            'estado' => $_GET['estado'] ?? '',
            'orden' => $orden,
            'dir' => $dir,
        ];
        $page = max(1, (int)($_GET['pagina'] ?? 1));

        try {
            $result = $this->model->search($filters, $page);
        } catch (InvalidArgumentException $e) {
            http_response_code(422); echo escape($e->getMessage()); return;
        }

        // Fetch spaces for selector
        $spaces = $this->db->query('SELECT id_espacio, nombre_espacio FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);

        $success = $_SESSION['mat_success'] ?? '';
        unset($_SESSION['mat_success']);
        $canManageInfants = (new AdminAccessPolicy($this->db))->actorCanAdmin((int)$user['id_usuario']);

        renderView('infants/index', [
            'filters' => $filters,
            'result' => $result,
            'spaces' => $spaces,
            'page' => $page,
            'user' => $user,
            'success' => $success,
            'canManageInfants' => $canManageInfants,
        ]);
    }

    public function waitlist(array $user): void
    {
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin((int)$user['id_usuario'])) {
            require_once __DIR__ . '/../middleware/AuthMiddleware.php'; AuthMiddleware::renderAccessDenied(); return;
        }
        $aspirant = null;
        if (array_key_exists('aspirant_dni', $_GET)) {
            try {
                $aspirant = $this->model->findAspirant($_GET['aspirant_dni']);
                if ($aspirant === null) { http_response_code(404); echo 'Aspirante no encontrado.'; return; }
            } catch (InvalidArgumentException $e) {
                http_response_code(422); echo escape($e->getMessage()); return;
            }
        }
        $idEspacio = filter_input(INPUT_GET, 'id_espacio', FILTER_VALIDATE_INT) ?: null;
        $waitlist = $this->model->listWaitlist($idEspacio);
        $spaces = $this->db->query('SELECT id_espacio, nombre_espacio, cupo_disponible FROM espacio_formativo ORDER BY id_espacio')->fetchAll(PDO::FETCH_ASSOC);

        $error = $_SESSION['waitlist_error'] ?? '';
        $success = $_SESSION['waitlist_success'] ?? '';
        unset($_SESSION['waitlist_error'], $_SESSION['waitlist_success']);

        renderView('infants/waitlist', [
            'waitlist' => $waitlist,
            'aspirant' => $aspirant,
            'offers' => (new VacancyReservations($this->db))->listPending($idEspacio),
            'spaces' => $spaces,
            'idEspacio' => $idEspacio,
            'error' => $error,
            'success' => $success,
        ]);
    }

    public function respondOffer(array $user, bool $accept): void
    {
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin((int)$user['id_usuario'])) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $id = $_POST['id_espera'] ?? null; $space = $_POST['id_espacio'] ?? null;
        if (!is_scalar($id) || !is_scalar($space) || !filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) || !filter_var($space, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]])) {
            http_response_code(422); echo 'Oferta inválida.'; return;
        }
        try {
            (new VacancyReservations($this->db))->respond((int)$id,(int)$space,(int)$user['id_usuario'],$accept);
            echo $accept ? 'Vacante aceptada. Pendiente de matrícula.' : 'Vacante rechazada.';
        } catch (UnexpectedValueException $e) {
            http_response_code(403); echo 'Acceso denegado.';
        } catch (OutOfBoundsException $e) {
            http_response_code(404); echo escape($e->getMessage());
        } catch (DomainException $e) {
            http_response_code(409); echo escape($e->getMessage());
        } catch (Throwable $e) {
            http_response_code(500); echo 'No se pudo registrar la respuesta.';
        }
    }

    public function expireOffers(array $user): void
    {
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin((int)$user['id_usuario'])) {
            http_response_code(403);
            echo 'Acceso denegado.';
            return;
        }
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }
        require_once __DIR__ . '/../models/CronAutomations.php';
        try {
            $this->db->beginTransaction();
            $expired = (new CronAutomations($this->db))->expireWaitlistVacancies();
            if ($expired > 0) {
                $audit = $this->db->prepare('INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen) VALUES (?, ?, ?, ?, ?, ?)');
                $audit->execute([(int)$user['id_usuario'], 'Vencer Vacantes', 'lista_espera', 0, json_encode(['vacantes_expiradas' => $expired], JSON_THROW_ON_ERROR), $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
            }
            $this->db->commit();
            $_SESSION['waitlist_success'] = $expired > 0
                ? "Se procesaron {$expired} vacante(s) FIFO vencida(s) y se promovió la cola."
                : 'No hay vacantes notificadas vencidas para procesar.';
        } catch (Throwable) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $_SESSION['waitlist_error'] = 'No se pudieron procesar los vencimientos FIFO.';
        }
        redirectTo('/infantes/espera');
    }

    public function enqueue(array $user): void
    {
        if (!(new AdminAccessPolicy($this->db))->actorCanAdmin((int)$user['id_usuario'])) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        }
        if (!validCsrf()) {
            http_response_code(403); echo 'Solicitud inválida.'; return;
        }

        try {
            $res = $this->model->enqueue($_POST, (int)$user['id_usuario']);
            $_SESSION['waitlist_success'] = "¡Aspirante {$res['infante']} encolado en {$res['salita']}! Posición de orden FIFO: #{$res['posicion']}.";
            redirectTo('/infantes/espera' . (!empty($_POST['id_espacio']) ? '?id_espacio=' . (int)$_POST['id_espacio'] : ''));
        } catch (DomainException $e) {
            http_response_code(409);
            echo escape($e->getMessage());
            return;
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            echo escape($e->getMessage());
            return;
        } catch (UnexpectedValueException $e) {
            http_response_code(403); echo 'Acceso denegado.'; return;
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo escape($e->getMessage());
            return;
        }
    }

    public function vacancyTokenForm(): void
    {
        $token = is_string($_GET['token'] ?? null) ? trim($_GET['token']) : '';
        $preDecision = is_string($_GET['decision'] ?? null) ? trim($_GET['decision']) : '';
        if (!in_array($preDecision, ['aceptar', 'rechazar'], true)) {
            $preDecision = '';
        }
        $offer = $token !== '' ? (new VacancyReservations($this->db))->findByToken($token) : null;
        if (!$offer) {
            http_response_code(404);
        }
        renderView('infants/vacancy_response', [
            'token' => $token,
            'offer' => $offer,
            'preDecision' => $preDecision,
            'error' => '',
            'result' => null,
        ]);
    }

    public function vacancyTokenSubmit(): void
    {
        if (!validCsrf()) {
            http_response_code(403);
            echo 'Solicitud inválida.';
            return;
        }
        $token = is_string($_POST['token'] ?? null) ? trim($_POST['token']) : '';
        $decision = is_string($_POST['decision'] ?? null) ? trim($_POST['decision']) : '';
        $reservations = new VacancyReservations($this->db);
        $offer = $token !== '' ? $reservations->findByToken($token) : null;

        if (!$offer || !in_array($decision, ['aceptar', 'rechazar'], true)) {
            http_response_code(400);
            renderView('infants/vacancy_response', [
                'token' => $token,
                'offer' => $offer,
                'preDecision' => '',
                'error' => 'La solicitud de respuesta es inválida.',
                'result' => null,
            ]);
            return;
        }

        try {
            $res = $reservations->respondByToken($token, $decision === 'aceptar');
            $updated = $reservations->findByToken($token);
            renderView('infants/vacancy_response', [
                'token' => $token,
                'offer' => $updated ?? $offer,
                'preDecision' => $decision,
                'error' => '',
                'result' => $res,
            ]);
        } catch (DomainException|OutOfBoundsException $e) {
            http_response_code($e instanceof OutOfBoundsException ? 404 : 409);
            renderView('infants/vacancy_response', [
                'token' => $token,
                'offer' => $offer,
                'preDecision' => $decision,
                'error' => $e->getMessage(),
                'result' => null,
            ]);
        } catch (Throwable) {
            http_response_code(503);
            renderView('infants/vacancy_response', [
                'token' => $token,
                'offer' => $offer,
                'preDecision' => $decision,
                'error' => 'No se pudo procesar tu respuesta. Intentá nuevamente más tarde.',
                'result' => null,
            ]);
        }
    }
}
