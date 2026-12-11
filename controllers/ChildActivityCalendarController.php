<?php
declare(strict_types=1);
require_once __DIR__.'/../models/ChildActivityCalendar.php';
require_once __DIR__.'/../lib/Seed/ChildActivitySchedule.php';
final class ChildActivityCalendarController
{
    public function __construct(private ChildActivityCalendar $model) {}
    public function handle(array $user, bool $save = false): void
    {
        $admin = ($user['role'] ?? '') === 'SuperAdmin';
        $error = ''; $form = []; $editing = false;
        $from = is_string($_GET['from'] ?? null) ? $_GET['from'] : date('Y-m-01');
        $to = is_string($_GET['to'] ?? null) ? $_GET['to'] : date('Y-m-t');
        if ($save) {
            if (!$admin) { http_response_code(403); echo 'Acceso denegado.'; return; }
            if (!validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
            foreach (['date','activity','status','label','source','start','end','id','revision'] as $key) $form[$key] = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
            $form['provisional'] = ($_POST['provisional'] ?? '') === '1';
            $editing = $form['id'] !== '';
            $row = $form; $row['start'] = $form['start'] === '' ? null : $form['start']; $row['end'] = $form['end'] === '' ? null : $form['end'];
            try {
                if ($editing) {
                    if (!ctype_digit($form['id']) || (int)$form['id'] < 1 || !ctype_digit($form['revision']) || (int)$form['revision'] < 1) throw new InvalidArgumentException('invalid_input');
                    $this->model->update((int)$user['id_usuario'], (int)$form['id'], (int)$form['revision'], $row);
                } else $this->model->create((int)$user['id_usuario'], $row);
                redirectTo('/calendario-infantil');
            } catch (InvalidArgumentException) { http_response_code(422); $error = 'invalid_input'; }
            catch (DomainException $e) {
                $code = $e->getMessage();
                if ($code === 'forbidden') { http_response_code(403); echo 'Acceso denegado.'; return; }
                http_response_code(409); $error = in_array($code, ['conflict','already_exists'], true) ? $code : 'conflict';
            } catch (Throwable) { http_response_code(503); echo 'Servicio temporalmente no disponible.'; return; }
        }
        $preview = [];
        try { $rows = $this->model->list($from, $to); $preview = ChildActivitySchedule::preview($rows, $from, $to); }
        catch (InvalidArgumentException) { http_response_code(422); $error = 'invalid_input'; $rows = []; }
        catch (Throwable) { http_response_code(503); echo 'Servicio temporalmente no disponible.'; return; }
        if (!$save && $admin && is_string($_GET['edit'] ?? null) && ctype_digit($_GET['edit'])) {
            foreach ($rows as $row) if ((string)$row['id'] === $_GET['edit']) {
                $form = ['id'=>(string)$row['id'],'revision'=>(string)$row['revision'],'date'=>$row['activity_date'],'activity'=>$row['activity'],'status'=>$row['status'],'label'=>$row['label'],'source'=>$row['source'],'provisional'=>(bool)$row['provisional'],'start'=>$row['start_time'] ?? '', 'end'=>$row['end_time'] ?? ''];
                $editing = true; break;
            }
        }
        renderView('calendar/child-activity', compact('user','rows','preview','from','to','admin','form','editing','error'));
    }
}
