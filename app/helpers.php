<?php
// path: app/helpers.php
declare(strict_types=1);

namespace Socket;

use Exception;

/**
 * Start the PHP session for the application.
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('SOCKETSESSID');
        session_set_cookie_params([
            'httponly' => true,
            'secure' => false,
            'samesite' => 'Lax',
            'path' => '/',
        ]);
        session_start();
    }
}

/**
 * Redirect to a different location and exit.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Fetch a POST field safely.
 */
function post(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $default;
}

/**
 * Sanitize output for HTML contexts.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Persist a flash message in session.
 */
function setFlash(string $key, string $message): void
{
    startSession();
    $_SESSION['flash'][$key] = $message;
}

/**
 * Retrieve and clear a flash message.
 */
function getFlash(string $key): ?string
{
    startSession();
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $message = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return $message;
}

/**
 * Generate a CSRF token and persist it.
 */
function csrfToken(): string
{
    startSession();
    $token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;

    return $token;
}

/**
 * Validate the provided CSRF token.
 */
function validateCsrf(?string $token): bool
{
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string) $token);
}

/**
 * Ensure a POST request is valid before mutating operations.
 *
 * @throws Exception
 */
function requirePostWithCsrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method.');
    }

    if (!validateCsrf($_POST['csrf_token'] ?? null)) {
        throw new Exception('Invalid CSRF token.');
    }
}

/**
 * Normalize Ethiopian mobile phone numbers into +2519XXXXXXXX format.
 */
function normalizeEthiopianPhone(string $input): ?string
{
    $digits = preg_replace('/\D+/', '', $input);

    if ($digits === '') {
        return null;
    }

    if (str_starts_with($digits, '251')) {
        $digits = substr($digits, 3);
    } elseif (str_starts_with($digits, '0')) {
        $digits = substr($digits, 1);
    }

    if (strlen($digits) !== 9 || $digits[0] !== '9') {
        return null;
    }

    return '+251' . $digits;
}
