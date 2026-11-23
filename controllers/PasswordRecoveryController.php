<?php
declare(strict_types=1);

final class PasswordRecoveryController
{
    private const NOTICE = 'Si los datos coinciden con una cuenta activa, recibirá un código en su correo';
    private const INVALID = 'El código ingresado es inválido o ha expirado';
    public function __construct(private Closure $service, private ?Closure $local = null) {}

    public function handle(bool $reset, bool $post): void
    {
        header('Cache-Control: no-store');
        if ($post && !validCsrf()) { http_response_code(403); echo 'Solicitud inválida.'; return; }
        $field = static fn(string $name): string => is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
        $identity = ['dni'=>'', 'email'=>'']; $error = ''; $notice = '';
        if ($post) {
            $identity = ['dni'=>$field('dni'), 'email'=>$field('email')];
            // Confine persistence/configuration failures to this public recovery boundary.
            // Never pass raw exceptions (including PDO/provider messages) to the global logger.
            try {
                $service = ($this->service)();
                if ($reset) {
                    $error = $service->consume($identity, $field('code'), $field('password'), $field('confirmation'));
                } else {
                    $masked = $service->requestWithConfirmation($identity['dni'], $identity['email'], $_SERVER['REMOTE_ADDR'] ?? '');
                    if ($masked !== null) $notice = 'Se envió un código al correo '.$masked;
                }
            } catch (Throwable) {
                $error = $reset ? self::INVALID : self::NOTICE;
            }
            if (!$reset) { $reset = true; if ($notice === '') $notice = self::NOTICE; $error = ''; }
            elseif ($error === '') {
                $_SESSION['password_recovery_complete'] = true;
                redirectTo('/login');
            } else { http_response_code(422); }
        }
        $localNotice = false;
        try { $localNotice = $this->local !== null && ($this->local)() === true; } catch (Throwable) {}
        renderView($reset ? 'auth/password_recovery_reset' : 'auth/password_recovery', compact('identity','error','notice','localNotice'));
    }
}
