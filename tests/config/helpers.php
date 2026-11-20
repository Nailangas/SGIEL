<?php
declare(strict_types=1);

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function validCsrf(): bool
{
    return isset($_SESSION['csrf']) && is_string($_POST['csrf'] ?? null)
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function redirectTo(string $path): never
{
    header('Location: ' . BASE_PATH . $path, true, 303);
    exit;
}

function destroyWebSession(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'],
        'secure' => $params['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_destroy();
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function renderView(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $root = is_dir(__DIR__ . '/../models') ? dirname(__DIR__) : dirname(__DIR__, 2);
    require $root . '/views/' . $view . '.php';
}
