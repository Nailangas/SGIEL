<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; font-src 'self' https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), camera=(), microphone=(), payment=()');
header('Cross-Origin-Opener-Policy: same-origin');
if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');

// Built-in server uses SCRIPT_NAME for requested paths; Apache uses the front controller.
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$base = PHP_SAPI === 'cli-server' && !str_ends_with($script, '/index.php') ? '' : rtrim(str_replace('\\', '/', dirname($script)), '/.');
define('BASE_PATH', $base);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if ($base !== '' && str_starts_with($path, $base . '/')) $path = substr($path, strlen($base));
if ($path === '/index.php') $path = '/';
// Only these public assets are allowed through direct front-controller bypass.
$allowedStatic = [
    '/public/style.css' => 'text/css; charset=UTF-8',
    '/public/kiosk-ui.css' => 'text/css; charset=UTF-8',
    '/public/spaces-ui.css' => 'text/css; charset=UTF-8',
    '/public/attendance-ui.css' => 'text/css; charset=UTF-8',
    '/public/assignments-ui.css' => 'text/css; charset=UTF-8',
    '/public/operational-overview.css' => 'text/css; charset=UTF-8',
    '/public/dashboard-ui.css' => 'text/css; charset=UTF-8',
    '/public/consultant.css' => 'text/css; charset=UTF-8',
    '/public/theme.js' => 'application/javascript; charset=UTF-8',
    '/public/kiosk-ui.js' => 'application/javascript; charset=UTF-8',
    '/public/sgiel-ui.js' => 'application/javascript; charset=UTF-8',
    '/public/dashboard-ui.js' => 'application/javascript; charset=UTF-8',
    '/public/liquidation-ui.js' => 'application/javascript; charset=UTF-8',
    '/public/insurance-ui.js' => 'application/javascript; charset=UTF-8',
    '/public/annual-report-ui.js' => 'application/javascript; charset=UTF-8',
    '/public/spaces-ui.js' => 'application/javascript; charset=UTF-8',
    '/public/personnel-ui.js' => 'application/javascript; charset=UTF-8',
    '/public/infants-ui.js' => 'application/javascript; charset=UTF-8',
    '/public/consultant.js' => 'application/javascript; charset=UTF-8',
    '/public/evidence-upload.js' => 'application/javascript; charset=UTF-8',
    '/public/js/dni-display.js' => 'application/javascript; charset=UTF-8',
];
$isAllowedAsset = isset($allowedStatic[$path]);
$assetMime = $allowedStatic[$path] ?? null;
if (!$isAllowedAsset && str_starts_with($path, '/public/assets/') && !str_contains($path, '..')) {
    $targetFile = __DIR__ . $path;
    if (is_file($targetFile)) {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $assetMimes = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'ttf' => 'font/ttf',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'ico' => 'image/x-icon',
        ];
        $assetMime = $assetMimes[$ext] ?? 'application/octet-stream';
        $isAllowedAsset = true;
    }
}
if ($isAllowedAsset && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $file = __DIR__ . $path;
    if (is_file($file)) {
        header('Content-Type: ' . $assetMime);
        readfile($file);
        exit;
    }
}
$routes = require __DIR__ . '/config/routes.php';
if (preg_match('#^/infantes/medica/([1-9][0-9]*)$#', $path, $medRouteMatch) === 1) {
    $_GET['id'] = $medRouteMatch[1];
    $path = '/infantes/medica';
}
if (!isset($routes[$path])) {
    http_response_code(404);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') && is_file(__DIR__ . '/views/errors/404.php')) {
        require __DIR__ . '/views/errors/404.php';
        exit;
    }
    exit('Página no encontrada.');
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!isset($routes[$path][$method])) {
    header('Allow: ' . implode(', ', array_keys($routes[$path])));
    http_response_code(405); exit('Método no permitido.');
}
require_once __DIR__ . '/config/bootstrap.php';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('SGIELSESSID');
session_set_cookie_params([
    'lifetime' => 0, 'path' => ($base ?: '') . '/',
    'secure' => isHttpsRequest(),
    'httponly' => true, 'samesite' => 'Lax',
]);
// Keep the explicit no-store policy; PHP's default limiter otherwise replaces it.
session_cache_limiter('');
session_start();
try {
    [$action, $roles] = $routes[$path][$method];
    if (in_array($action, ['passwordRecovery', 'passwordRecoveryReset'], true)) {
        // The optional closure is supplied only by an embedding PHP dispatcher, never HTTP input.
        $controller = isset($passwordRecoveryFactory) ? $passwordRecoveryFactory() : passwordRecoveryController();
        $controller->handle($action === 'passwordRecoveryReset', $method === 'POST');
        exit;
    }
    // Rendering the login form does not require a healthy database connection.
    if ($action === 'loginForm') {
        $rawNext = $_GET['next'] ?? $_SESSION['auth_intended_destination'] ?? '';
        $next = is_string($rawNext) ? (validateProtectedGetDestination($rawNext, $routes) ?? '') : '';
        renderView('auth/login', ['error' => '', 'next' => $next]);
        exit;
    }
    if ($roles && !isset($_SESSION['user_id'])) {
        $intended = ($method === 'GET')
            ? validateProtectedGetDestination((string)($_SERVER['REQUEST_URI'] ?? ''), $routes)
            : null;
        if ($intended !== null) {
            $_SESSION['auth_intended_destination'] = $intended;
            redirectTo('/login?next=' . rawurlencode($intended));
        }
        redirectTo('/login');
    }
    $db = Database::getConexion();
    $users = new Usuario($db);
    require_once __DIR__ . '/middleware/RolePreview.php';
    require_once __DIR__ . '/controllers/RolePreviewController.php';
    $preview = new RolePreview(new DirectorPolicy($db));
    $auth = new AuthController($users, new LogAuditoria($db));
    $user = $roles ? (new AuthMiddleware($users, $preview))->requireUser($roles, in_array($action, ['changePassword', 'changePasswordSave', 'logout'], true)) : null;
    if ($user && in_array($path, ['/memoria-anual', '/secretario-redactor', '/redactor-asistente'], true) && $method === 'GET') {
        header('Permissions-Policy: geolocation=(), camera=(), microphone=(self), payment=()');
    }
    if ($user) {
        $real = $user;
        $real['role'] = $user['real_role'] ?? $user['role'];
        $user['can_preview_role'] = $preview->eligible($real);
    }
    $GLOBALS['sgiel_effective_user'] = $user;
    if (in_array($action, ['childCalendar', 'childCalendarSave'], true)) require_once __DIR__ . '/controllers/ChildActivityCalendarController.php';
    if (in_array($action, ['infantBatch','infantBatchSave'], true)) {
        require_once __DIR__ . '/models/InfantBatch.php';
        require_once __DIR__ . '/controllers/InfantBatchController.php';
    }
    if ($action === 'expiredMedicalAlerts') {
        require_once __DIR__ . '/controllers/ExpiredMedicalAlertController.php';
    }
    if ($action === 'roomAttendanceOmissionAlerts') {
        require_once __DIR__ . '/controllers/RoomAttendanceOmissionAlertController.php';
    }
    if ($action === 'attendanceHistory') { require_once __DIR__ . '/models/AdminAccessPolicy.php'; require_once __DIR__ . '/models/AttendanceHistory.php'; require_once __DIR__ . '/controllers/AttendanceHistoryController.php'; }
    if ($action === 'dailyPresence') { require_once __DIR__ . '/models/AdminAccessPolicy.php'; require_once __DIR__ . '/models/AttendanceHistory.php'; require_once __DIR__ . '/controllers/AttendanceHistoryController.php'; }
    if ($action === 'preventiveHealth') require_once __DIR__ . '/controllers/PreventiveHealthController.php';
    if (in_array($action, ['insuranceIncidentList', 'insuranceIncidentCreate', 'insuranceIncidentStatus'], true)) { require_once __DIR__ . '/models/InsuranceIncident.php'; require_once __DIR__ . '/controllers/InsuranceIncidentController.php'; }
    if (in_array($action, ['protectedEvidenceList', 'protectedEvidenceUpload', 'protectedEvidenceDownload'], true)) {
        require_once __DIR__ . '/models/ProtectedEvidence.php';
        require_once __DIR__ . '/controllers/ProtectedEvidenceController.php';
    }
    if (in_array($action, ['reportIncidentShow', 'reportIncidentSave'], true)) {
        require_once __DIR__ . '/models/ProtectedEvidence.php';
        require_once __DIR__ . '/models/ReportIncidentSelection.php';
        require_once __DIR__ . '/controllers/ReportIncidentController.php';
    }
    if (in_array($action, ['reportEvidenceShow', 'reportEvidenceSave', 'reportAttachmentUpload', 'reportAttachmentDownload'], true)) {
        require_once __DIR__ . '/models/ReportAttachment.php';
        require_once __DIR__ . '/controllers/ReportAttachmentController.php';
    }
    if (in_array($action, ['reportEvidenceShow', 'reportEvidenceSave', 'reportAttachmentUpload', 'reportAttachmentDownload'], true)) {
        require_once __DIR__ . '/models/ProtectedEvidence.php';
        require_once __DIR__ . '/models/ReportEvidence.php';
        require_once __DIR__ . '/controllers/ReportEvidenceController.php';
    }
    if (in_array($action, ['personnelWebReset', 'personnelWebResetSave', 'personnelPin', 'personnelPinSave'], true)) require_once __DIR__ . '/models/AdminAccessPolicy.php';
    if ($action === 'consultantConsult') require_once __DIR__ . '/controllers/ConsultantController.php';
    if (in_array($action, ['payment_records', 'payment_register', 'payment_cancel'], true)) {
        require_once __DIR__ . '/models/LiquidationPayment.php';
        require_once __DIR__ . '/controllers/LiquidationPaymentController.php';
    }
    match ($action) {
        'consultantConsult' => (new ConsultantController($db))->consult($user),
        'preventiveHealth' => (new PreventiveHealthController($db))->show($user),
        'rolePreview' => (new RolePreviewController($preview))->handle($user),
        'login' => $auth->login(),
        'logout' => $auth->logout($user),
        'changePassword' => $auth->changePassword($user),
        'changePasswordSave' => $auth->changePassword($user, true),
        'personnelWebReset' => (new PersonnelWebAccountResetController(new PersonnelWebAccountReset($db), new AdminAccessPolicy($db)))->handle($user),
        'personnelWebResetSave' => (new PersonnelWebAccountResetController(new PersonnelWebAccountReset($db), new AdminAccessPolicy($db)))->handle($user, true),
        'dashboard' => (new DashboardController($db))->show($user),
        'childCalendar' => (new ChildActivityCalendarController(new ChildActivityCalendar($db)))->handle($user),
        'childCalendarSave' => (new ChildActivityCalendarController(new ChildActivityCalendar($db)))->handle($user, true),
        'availability' => (new AvailabilityController(new AuxiliaryAvailability($db)))->handle($user),
        'availabilitySave' => (new AvailabilityController(new AuxiliaryAvailability($db)))->handle($user,true),
        'absenceNotice' => (new NoticeOfAbsenceController(new NoticeOfAbsence($db)))->handle($user),
        'absenceNoticeSave' => (new NoticeOfAbsenceController(new NoticeOfAbsence($db)))->handle($user,true),
        'absenceNoticeCancel' => (new NoticeOfAbsenceController(new NoticeOfAbsence($db)))->cancel($user),
        'absenceNoticeReview' => (new NoticeOfAbsenceController(new NoticeOfAbsence($db)))->review($user),
        'absenceNoticeReviewConfirm' => (new NoticeOfAbsenceController(new NoticeOfAbsence($db)))->confirmReview($user),
        'assignmentBoard' => (new AssignmentController(new RoomShiftAssignment($db)))->board($user),
        'assignmentSave' => (new AssignmentController(new RoomShiftAssignment($db)))->assign($user),
        'assignmentHabitualSave' => (new AssignmentController(new RoomShiftAssignment($db)))->assignHabitual($user),
        'terminalShow' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->manage($user),
        'terminalEnable' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->manage($user, true),
        'kioskShow' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->show(),
        'kioskPunch' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->punch(),
        'kioskVerify' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->verifyEmailChallenge(),
        'kioskVerifyResend' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->resendEmailChallenge(),
        'kioskVerifyCancel' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->cancelVerification(),
        'kioskRequestCode' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->requestEmailCode(),
        'kioskPunchWithCode' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->punchWithCode(),
        'kioskMobileConfirmShow' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->mobileConfirmShow(),
        'kioskMobileConfirmPost' => (new KioskController(new KioskAttendance($db), new KioskTerminal($db), new DirectorPolicy($db), admins: new AdminAccessPolicy($db)))->mobileConfirmPost(),
        'attendanceHistory' => (new AttendanceHistoryController(new AttendanceHistory($db), new AdminAccessPolicy($db)))->show($user),
        'dailyPresence' => (new AttendanceHistoryController(new AttendanceHistory($db), new AdminAccessPolicy($db)))->presence($user),
        'jornadasInconclusas' => (new JornadaController(new KioskAttendance($db)))->list($user),
        'jornadasRegularize' => (new JornadaController(new KioskAttendance($db)))->regularize($user),
        'payment_records' => (new LiquidationPaymentController(static fn(): PDO => $db))->view(),
        'payment_register' => (new LiquidationPaymentController(static fn(): PDO => $db))->register(),
        'payment_cancel' => (new LiquidationPaymentController(static fn(): PDO => $db))->cancel(),
        'liquidationForm' => (new LiquidationController(new WeeklyLiquidation($db), $db))->form($user),
        'liquidationEmit' => (new LiquidationController(new WeeklyLiquidation($db), $db))->emit($user),
        'liquidationReceipt' => (new LiquidationController(new WeeklyLiquidation($db), $db))->receipt($user),
        'spaceList' => (new SpaceController(new SpaceRegistry($db), new DirectorPolicy($db)))->handle($user),
        'spaceSave' => (new SpaceController(new SpaceRegistry($db), new DirectorPolicy($db)))->handle($user, true),
        'tutorList' => (new TutorController(new TutorRegistry($db), new DirectorPolicy($db)))->handle($user),
        'tutorSave' => (new TutorController(new TutorRegistry($db), new DirectorPolicy($db)))->handle($user, true),
        'tutorEdit' => (new TutorEditingController(new TutorEditing($db), new DirectorPolicy($db)))->handle($user),
        'tutorUpdate' => (new TutorEditingController(new TutorEditing($db), new DirectorPolicy($db)))->handle($user, true),
        'tutorNotifyEmail' => (new TutorNotificationController(new TutorNotification($db)))->sendEmail($user),
        'infantSearch' => (new InfantController(new InfantRegistry($db), $db))->search($user),
        'infantRegistrationPdf' => (new InfantController(new InfantRegistry($db), $db))->registrationTemplatePdf(),
        'infantExportPdf' => (new InfantController(new InfantRegistry($db), $db))->exportPdf($user),
        'infantFichaPdf' => (new InfantController(new InfantRegistry($db), $db))->fichaPdf(),
        'observationList' => (new PedagogicalObservationController(new PedagogicalObservation($db, new DirectorPolicy($db))))->handle($user),
        'observationCreate' => (new PedagogicalObservationController(new PedagogicalObservation($db, new DirectorPolicy($db))))->handle($user, true),
        'infantEdit' => (new InfantEditingController(new InfantEditing($db), new AdminAccessPolicy($db)))->handle($user),
        'infantUpdate' => (new InfantEditingController(new InfantEditing($db), new AdminAccessPolicy($db)))->handle($user, true),
        'infantCustody' => (new InfantCustodyController(new InfantCustody($db)))->show($user),
        'infantCreateForm' => (new MatriculationController(new InfantMatriculation($db), $db))->createForm($user),
        'infantCreateSubmit' => (new MatriculationController(new InfantMatriculation($db), $db))->createSubmit($user),
        'matriculateForm' => (new MatriculationController(new InfantMatriculation($db), $db))->form($user),
        'matriculateSubmit' => (new MatriculationController(new InfantMatriculation($db), $db))->matriculate($user),
        'infantBatch' => (new InfantBatchController(new InfantBatch($db), new AdminAccessPolicy($db)))->handle($user),
        'infantBatchSave' => (new InfantBatchController(new InfantBatch($db), new AdminAccessPolicy($db)))->handle($user, true),
        'infantArchive' => (new InfantArchivalController(new InfantArchival($db), new AdminAccessPolicy($db)))->handle($user),
        'infantArchiveSave' => (new InfantArchivalController(new InfantArchival($db), new AdminAccessPolicy($db)))->handle($user, true),
        'infantDossier' => (new MatriculationController(new InfantMatriculation($db), $db))->dossier($user),
        'medicalShow' => (new MedicalController(new MedicalRecord($db)))->show($user),
        'medicalSaveBasic' => (new MedicalController(new MedicalRecord($db)))->saveBasic($user),
        'medicalAddComponent' => (new MedicalController(new MedicalRecord($db)))->addComponent($user),
        'alertsInbox' => (new AlertController(new SystemAlert($db), $db))->index($user),
        'alertResolve' => (new AlertController(new SystemAlert($db), $db))->resolve($user),
        'alertResolveBatch' => (new AlertController(new SystemAlert($db), $db))->resolveBatch($user),
        'alertRunControls' => (new AlertController(new SystemAlert($db), $db))->runControls($user),
        'expiredMedicalAlerts' => (new ExpiredMedicalAlertController(new ExpiredMedicalAlert($db)))->show($user),
        'roomAttendanceOmissionAlerts' => (new RoomAttendanceOmissionAlertController(new RoomAttendanceOmissionAlert($db)))->show($user),
        'protectedEvidenceList' => (new ProtectedEvidenceController(new ProtectedEvidence($db)))->list($user),
        'protectedEvidenceUpload' => (new ProtectedEvidenceController(new ProtectedEvidence($db)))->upload($user),
        'protectedEvidenceDownload' => (new ProtectedEvidenceController(new ProtectedEvidence($db)))->download($user),
        'insuranceIncidentList' => (new InsuranceIncidentController(new InsuranceIncident($db)))->list($user),
        'insuranceIncidentCreate' => (new InsuranceIncidentController(new InsuranceIncident($db)))->create($user),
        'insuranceIncidentStatus' => (new InsuranceIncidentController(new InsuranceIncident($db)))->updateStatus($user),
        'insuranceList' => (new InsuranceController(new InsurancePolicy($db)))->list($user),
        'insuranceSave' => (new InsuranceController(new InsurancePolicy($db)))->save($user),
        'insuranceEdit' => (new InsuranceController(new InsurancePolicy($db)))->edit($user),
        'insuranceChange' => (new InsuranceController(new InsurancePolicy($db)))->change($user),
        'reportIncidentShow' => (new ReportIncidentController(new ReportIncidentSelection($db)))->show($user),
        'reportIncidentSave' => (new ReportIncidentController(new ReportIncidentSelection($db)))->save($user),
        'reportEvidenceShow' => (new ReportEvidenceController(new ReportEvidence($db)))->withAttachments(new ReportAttachment($db))->show($user),
        'reportEvidenceSave' => (new ReportEvidenceController(new ReportEvidence($db)))->withAttachments(new ReportAttachment($db))->save($user),
        'reportAttachmentSelect' => (new ReportAttachmentController(new ReportAttachment($db), new ReportEvidenceController(new ReportEvidence($db), new ReportAttachment($db))))->select($user),
        'reportAttachmentUpload' => (new ReportAttachmentController(new ReportAttachment($db)))->upload($user),
        'reportAttachmentDownload' => (new ReportAttachmentController(new ReportAttachment($db)))->download($user),
        'annualReport' => (new AnnualReportController(new AnnualReportAI($db), $db))->show($user),
        'annualReportGenerate' => (new AnnualReportController(new AnnualReportAI($db), $db))->generate($user),
        'annualReportApprove' => (new AnnualReportController(new AnnualReportAI($db), $db))->approve($user),
        'annualReportSaveDraft' => (new AnnualReportController(new AnnualReportAI($db), $db))->saveDraft($user),
        'annualReportDiscard' => (new AnnualReportController(new AnnualReportAI($db), $db))->discard($user),
        'annualReportPdf' => (new AnnualReportController(new AnnualReportAI($db), $db))->downloadPdf($user),
        'annualReportReopen' => (new AnnualReportController(new AnnualReportAI($db), $db))->reopen($user),
        'annualReportHistoricalPdf' => (new AnnualReportController(new AnnualReportAI($db), $db))->historicalPdf($user),
        'attendanceForm' => (new AttendanceController(new InfantAttendance($db), $db))->form($user),
        'attendanceSubmit' => (new AttendanceController(new InfantAttendance($db), $db))->submit($user),
        'attendanceDeparture' => (new AttendanceController(new InfantAttendance($db), $db))->departure($user),
        'attendanceDepartureAnnul' => (new AttendanceController(new InfantAttendance($db), $db))->departureAnnul($user),
        'kitchenOrder' => (new AttendanceController(new InfantAttendance($db), $db))->kitchen($user),
        'kitchenEmit' => (new AttendanceController(new InfantAttendance($db), $db))->emit($user),
        'kitchenPdf' => (new AttendanceController(new InfantAttendance($db), $db))->kitchenPdf($user),
        'infantWaitlist' => (new InfantController(new InfantRegistry($db), $db))->waitlist($user),
        'infantOfferAccept' => (new InfantController(new InfantRegistry($db), $db))->respondOffer($user, true),
        'infantOfferReject' => (new InfantController(new InfantRegistry($db), $db))->respondOffer($user, false),
        'infantExpireOffers' => (new InfantController(new InfantRegistry($db), $db))->expireOffers($user),
        'infantEnqueue' => (new InfantController(new InfantRegistry($db), $db))->enqueue($user),
        'vacancyTokenForm' => (new InfantController(new InfantRegistry($db), $db))->vacancyTokenForm(),
        'vacancyTokenSubmit' => (new InfantController(new InfantRegistry($db), $db))->vacancyTokenSubmit(),
        'personnel' => (new PersonnelController(new PersonalVoluntario($db)))->index(),
        'personnelCreate' => (new PersonnelRegistrationController(new PersonnelRegistration($db)))->show(),
        'personnelSave' => (new PersonnelRegistrationController(new PersonnelRegistration($db)))->save($user),
        'personnelDeactivate' => (new PersonnelDeactivationController(new PersonnelDeactivation($db)))->handle($user),
        'personnelDeactivateSave' => (new PersonnelDeactivationController(new PersonnelDeactivation($db)))->handle($user,true),
        'personnelReactivate' => (new PersonnelReactivationController(new PersonnelReactivation($db)))->handle($user),
        'personnelReactivateSave' => (new PersonnelReactivationController(new PersonnelReactivation($db)))->handle($user, true),
        'personnelReactivateBatch' => (new PersonnelReactivationController(new PersonnelReactivation($db)))->handleBatch($user),
        'personnelPin' => (new PersonnelPinResetController(new PersonnelPinReset($db), new AdminAccessPolicy($db)))->handle($user),
        'personnelPinSave' => (new PersonnelPinResetController(new PersonnelPinReset($db), new AdminAccessPolicy($db)))->handle($user, true),
        'personnelEdit' => (new PersonnelEditingController(new PersonnelEditing($db)))->handle($user),
        'personnelUpdate' => (new PersonnelEditingController(new PersonnelEditing($db)))->handle($user, true),
        'personnelExport' => (new PersonnelController(new PersonalVoluntario($db)))->export(),
        'personnelExportPdf' => (new PersonnelController(new PersonalVoluntario($db)))->exportPdf(),
        'personnelRegistrationPdf' => (new PersonnelController(new PersonalVoluntario($db)))->registrationTemplatePdf(),
        'personnelFichaPdf' => (new PersonnelController(new PersonalVoluntario($db)))->fichaPdf(),
        'personnelDetail' => (new PersonnelController(new PersonalVoluntario($db)))->detail(),
        'settings' => (new SettingsController(new ParametroSistema($db)))->show(),
        'saveSettings' => (new SettingsController(new ParametroSistema($db)))->save($user),
        'audit' => (new AuditController(new LogAuditoria($db)))->index($user),
        'auditPdf' => (new AuditController(new LogAuditoria($db)))->exportPdf($user),
        'admin' => (new DashboardController($db))->show($user, true),
        default => (static function (): void {
            http_response_code(404);
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') && is_file(__DIR__ . '/views/errors/404.php')) {
                require __DIR__ . '/views/errors/404.php';
                exit;
            }
            exit('Página no encontrada.');
        })(),
    };
} catch (Throwable $error) {
    // Never log query parameters, passwords, session tokens or raw database exceptions.
    error_log('SGIEL: request failed (' . get_class($error) . '): ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
    http_response_code(503);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') && is_file(__DIR__ . '/views/errors/500.php')) {
        require __DIR__ . '/views/errors/500.php';
    } else {
        echo 'Servicio temporalmente no disponible. Intentá nuevamente más tarde.';
    }
}
