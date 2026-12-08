<?php
declare(strict_types=1);
final class InfantBatchController
{
    public function __construct(private InfantBatch $model, private AdminAccessPolicy $policy) {}
    public function handle(array $user, bool $save = false): void
    {
        $actor=(int)$user['id_usuario'];
        if (!$this->policy->actorCanAdmin($actor)) { require_once __DIR__ . '/../middleware/AuthMiddleware.php'; AuthMiddleware::renderAccessDenied(); return; }
        if ($save && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        try {
            if ($save) {
                $count=$this->model->apply($_POST,$actor);
                $_SESSION['flash_success'] = 'Se actualizaron ' . $count . ' expedientes exitosamente.';
                $filters = [];
                foreach (['dni','nombre','dni_tutor','apellido_tutor','id_espacio','turno','estado'] as $key) {
                    $value = $_POST['return_filters'][$key] ?? '';
                    if (is_string($value) && $value !== '' && strlen($value) <= 100) $filters[$key] = $value;
                }
                header('Location: ' . BASE_PATH . '/infantes' . ($filters ? '?' . http_build_query($filters) : ''), true, 303);
                exit;
            }
            $filters=[];
            foreach (['dni','nombre','dni_tutor','id_espacio','turno','estado'] as $key) {
                $value=$_GET[$key] ?? '';
                if (!is_string($value) || strlen($value)>100) throw new InvalidArgumentException();
                $filters[$key]=$value;
            }
            renderView('infants/batch',$this->model->search($filters)+['filters'=>$filters]);
        } catch (InvalidArgumentException $e) { http_response_code(400); echo 'Datos de lote inválidos.'; }
        catch (UnexpectedValueException $e) { http_response_code(403); echo 'Acceso denegado.'; }
        catch (DomainException $e) { http_response_code(409); echo escape($e->getMessage()); }
    }
}
