<?php

declare(strict_types=1);

// Everything a web page needs: session, security headers and view helpers.

use EasyTravel\Bookings;
use EasyTravel\Database;
use EasyTravel\Env;
use EasyTravel\Payment\SandboxGateway;
use EasyTravel\UserAccounts;

require __DIR__ . '/bootstrap.php';

ini_set('display_errors', Env::get('APP_ENV', 'production') === 'local' ? '1' : '0');
set_exception_handler(static function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    if (Env::get('APP_ENV', 'production') === 'local') {
        echo '<pre>' . e((string) $e) . '</pre>';
    } else {
        echo 'Something went wrong. Please try again later.';
    }
});

header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off' && ($_SERVER['HTTPS'] ?? '') !== '',
]);
ini_set('session.use_strict_mode', '1');
session_name('easy_travel');
session_start();

/** Escapes text for HTML. */
function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Path to a page or file, whatever folder the site is installed in. */
function url(string $path = ''): string
{
    static $base;
    $base ??= rtrim(preg_replace('#/(admin|api)$#', '', str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']))), '/');

    return $base . '/' . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** One trimmed query-string value; arrays and missing values become ''. */
function query(string $name): string
{
    return is_string($_GET[$name] ?? null) ? trim($_GET[$name]) : '';
}

function posted(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', posted('csrf')) || posted('csrf') === '') {
        flash('The form had expired. Please try again.', 'error');
        redirect('');
    }
}

function accounts(): UserAccounts
{
    return new UserAccounts(Database::connection());
}

function bookings(): Bookings
{
    return new Bookings(Database::connection(), new SandboxGateway());
}

/** @return array<string, mixed>|null */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user_id']) ? accounts()->find($_SESSION['user_id']) : null;
    }

    return $user;
}

function log_in(int $userId): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['user_id'] = $userId;
}

/** @return array<string, mixed> */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        if (!is_post()) {
            $_SESSION['after_login'] = ltrim(substr($_SERVER['REQUEST_URI'], strlen(url()) - 1), '/');
        }
        flash('Please sign in to continue.', 'info');
        redirect('login.php');
    }

    return $user;
}

/** @return array<string, mixed> */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        abort(403, 'This page is for administrators only.');
    }

    return $user;
}

function abort(int $status, string $message): never
{
    http_response_code($status);
    page_header('Error');
    echo '<section class="narrow"><h1>Sorry</h1><p>' . e($message) . '</p><p><a class="button" href="' . e(url()) . '">Back to home</a></p></section>';
    page_footer();
    exit;
}

function money(int $cents): string
{
    return number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, '.', ' ') . ' MAD';
}

function when(string $datetime, string $format = 'D j M Y, H:i'): string
{
    return (new DateTimeImmutable($datetime))->format($format);
}

function duration(string $from, string $to): string
{
    $minutes = intdiv(strtotime($to) - strtotime($from), 60);

    return sprintf('%dh%02d', intdiv($minutes, 60), $minutes % 60);
}

/** @param array<string, string> $errors */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<small class="error" id="' . e($field) . '-error">' . e($errors[$field]) . '</small>' : '';
}

/**
 * A labelled input that keeps its value and shows its error.
 *
 * @param array<string, string> $errors
 * @param array<string, string|int> $attributes
 */
function field(string $name, string $label, string $value = '', array $errors = [], array $attributes = []): string
{
    $attributes += ['type' => 'text', 'required' => 'required'];
    if (isset($errors[$name])) {
        $attributes += ['aria-invalid' => 'true', 'aria-describedby' => "$name-error"];
    }
    $html = '';
    foreach ($attributes as $key => $setting) {
        if ($setting !== '') {
            $html .= ' ' . $key . '="' . e($setting) . '"';
        }
    }

    return '<label class="field"><span>' . e($label) . '</span><input name="' . e($name) . '" value="' . e($value) . '"' . $html . '>'
        . field_error($errors, $name) . '</label>';
}

function icon(string $name): string
{
    $paths = [
        'plane' => '<path d="M21 3 3 10l7 3 3 7z"/><path d="m21 3-11 10"/>',
        'ticket' => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12"/>',
        'map' => '<path d="m3 6 6-2 6 2 6-2v14l-6 2-6-2-6 2z"/><path d="M9 4v14M15 6v14"/>',
        'compass' => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
        'mountain' => '<path d="m2 20 7-13 5 8 2-3 6 8z"/>',
        'tent' => '<path d="M12 4 2 20h20z"/><path d="m12 11-5 9h10z"/>',
        'fire' => '<path d="M12 3c1 4 6 6 6 11a6 6 0 0 1-12 0c0-3 2-4 3-7 2 1 3 2 3 4 1-2 1-5 0-8z"/>',
        'car' => '<path d="M4 16v-4l2-5h12l2 5v4zM3 12h18"/><circle cx="7.5" cy="17" r="1.8"/><circle cx="16.5" cy="17" r="1.8"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-4 3-6 6.5-6s6.5 2 6.5 6"/><path d="M16 5a3.5 3.5 0 0 1 0 6.5M18 14.5c2.3.8 3.5 2.7 3.5 5.5"/>',
    ];

    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' . $paths[$name] . '</svg>';
}

/** Shows a photo from public/images, or a coloured panel while it is missing. */
function photo(string $file, string $alt): string
{
    if (is_file(dirname(__DIR__) . '/public/images/' . $file)) {
        return '<img src="' . e(url('images/' . rawurlencode($file))) . '" alt="' . e($alt) . '" loading="lazy">';
    }

    return '<div class="photo-placeholder tone-' . (crc32($file) % 4) . '" role="img" aria-label="' . e($alt) . '">' . icon('plane') . '</div>';
}

function page_header(string $title): void
{
    $user = current_user();
    $page = basename($_SERVER['SCRIPT_NAME']);
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    require dirname(__DIR__) . '/templates/header.php';
}

function page_footer(): void
{
    require dirname(__DIR__) . '/templates/footer.php';
}
