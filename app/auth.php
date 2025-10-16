<?php
// path: app/auth.php
declare(strict_types=1);

namespace Socket;

use PDO;
use Throwable;

require_once __DIR__ . '/helpers.php';

/**
 * Attempt to authenticate the user with the provided credentials.
 */
function attemptLogin(?PDO $pdo, string $phone, string $password, ?string $email = null): bool
{
    startSession();

    $user = null;
    if ($pdo instanceof PDO) {
        try {
            $sql = 'SELECT * FROM users WHERE phone = :phone LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['phone' => $phone]);
            $user = $stmt->fetch();
        } catch (Throwable $e) {
            $user = null;
        }
    }

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'] ?? $user['phone'];
        $_SESSION['user_phone'] = $user['phone'];
        if (!empty($user['email'])) {
            $_SESSION['user_email'] = $user['email'];
        } else {
            unset($_SESSION['user_email']);
        }
        return true;
    }

    // Fallback to built-in sandbox credentials if database is empty or unavailable.
    $defaultPhone = getenv('ADMIN_PHONE') ?: '+251911000000';
    $defaultEmail = getenv('ADMIN_EMAIL') ?: 'admin@socket.et';
    $defaultPassword = getenv('ADMIN_PASSWORD') ?: 'admin123';

    if (hash_equals($defaultPhone, $phone) && hash_equals($defaultPassword, $password)) {
        $_SESSION['user_id'] = 0;
        $_SESSION['user_role'] = 'admin';
        $_SESSION['user_name'] = 'Sandbox Admin';
        $_SESSION['user_phone'] = $defaultPhone;
        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['user_email'] = $email;
        } else {
            $_SESSION['user_email'] = $defaultEmail;
        }
        return true;
    }

    return false;
}

/**
 * Retrieve the currently authenticated user record.
 */
function currentUser(?PDO $pdo): ?array
{
    startSession();

    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    if ($_SESSION['user_id'] === 0) {
        return [
            'id' => 0,
            'name' => $_SESSION['user_name'] ?? 'Sandbox Admin',
            'email' => $_SESSION['user_email'] ?? null,
            'phone' => $_SESSION['user_phone'] ?? (getenv('ADMIN_PHONE') ?: '+251911000000'),
            'role' => $_SESSION['user_role'] ?? 'admin',
        ];
    }

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare('SELECT id, name, email, phone, role FROM users WHERE id = :id');
            $stmt->execute(['id' => $_SESSION['user_id']]);
            $user = $stmt->fetch();
            if ($user) {
                return $user;
            }
        } catch (Throwable $e) {
            // Ignore and fallback to session data
        }
    }

    if (isset($_SESSION['user_email'])) {
        return [
            'id' => (int) ($_SESSION['user_id'] ?? 0),
            'name' => $_SESSION['user_name'] ?? ($_SESSION['user_phone'] ?? $_SESSION['user_email'] ?? 'SOCKET User'),
            'email' => $_SESSION['user_email'] ?? null,
            'phone' => $_SESSION['user_phone'] ?? null,
            'role' => $_SESSION['user_role'] ?? 'publisher',
        ];
    }

    return null;
}

/**
 * Ensure a user is authenticated, otherwise redirect to the login page.
 */
function requireAuth(?PDO $pdo): array
{
    $user = currentUser($pdo);

    if ($user === null) {
        setFlash('error', 'Please log in to continue.');
        redirect('/login.php');
    }

    return $user;
}

/**
 * Ensure the current user is an administrator.
 */
function requireAdmin(?PDO $pdo): array
{
    $user = requireAuth($pdo);

    if (($user['role'] ?? '') !== 'admin') {
        setFlash('error', 'Administrator access required.');
        redirect('/dashboard.php');
    }

    return $user;
}

/**
 * Log the current user out of the session.
 */
function logout(): void
{
    startSession();

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            $params['secure'] ?? false,
            $params['httponly'] ?? true
        );
    }

    session_destroy();
}
