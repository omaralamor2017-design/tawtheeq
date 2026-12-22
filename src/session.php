<?php
declare(strict_types=1);

session_name('tawtheeq');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => is_https(), 'path' => '/']);
session_start();

function logged_in(): bool
{
    // Tied to the password hash, so changing the password signs out every other session.
    $hash = store()->setting('password');
    return $hash !== '' && hash_equals(hash('sha256', $hash), (string) ($_SESSION['admin'] ?? ''));
}

function log_in(): void
{
    session_regenerate_id(true);
    $_SESSION['admin'] = hash('sha256', store()->setting('password'));
}

function require_login(): void
{
    if (!logged_in()) {
        redirect('admin.php');
    }
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function csrf_ok(): bool
{
    return is_string($_POST['csrf'] ?? null) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
