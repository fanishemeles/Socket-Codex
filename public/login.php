<?php
// path: public/login.php
declare(strict_types=1);

require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/db.sqlite.php';

Socket\startSession();

$pdo = null;
try {
    $pdo = Socket\getPdo();
} catch (\Throwable $mysqlException) {
    try {
        $pdo = Socket\getSqlitePdo();
    } catch (\Throwable $sqliteException) {
        $pdo = null;
    }
}

$error = null;
$phoneInput = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phoneInput = trim((string) ($_POST['phone'] ?? ''));
    $emailInput = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $normalizedPhone = Socket\normalizeEthiopianPhone($phoneInput);

    if ($normalizedPhone === null) {
        $error = 'Enter a valid Ethiopian mobile number (e.g. +2519XXXXXXX or 09XXXXXXXX).';
    } elseif ($emailInput !== '' && !filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address or leave the field blank.';
    } elseif ($password === '') {
        $error = 'Password is required.';
    } elseif (Socket\attemptLogin($pdo, $normalizedPhone, $password, $emailInput !== '' ? $emailInput : null)) {
        Socket\setFlash('success', 'Welcome back!');
        Socket\redirect('/dashboard.php');
    } else {
        $error = 'Invalid credentials. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &mdash; SOCKET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body class="bg-dark text-light d-flex align-items-center" style="min-height: 100vh;">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-6">
                <div class="card bg-secondary text-white shadow-lg">
                    <div class="card-body p-4">
                        <h1 class="h4 text-info fw-bold mb-3 text-center">SOCKET Access</h1>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= Socket\e($error); ?></div>
                        <?php endif; ?>
                        <form method="POST" novalidate>
                            <div class="mb-3">
                                <label for="phone" class="form-label">Ethiopian Phone</label>
                                <input type="tel" class="form-control bg-dark text-light" id="phone" name="phone" value="<?= Socket\e($phoneInput ?? ''); ?>" placeholder="+2519XXXXXXXX" required autofocus pattern="^(\+251|0)9\d{8}$">
                                <div class="form-text text-light">Use a +2519 or 09 prefix.</div>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email <span class="text-secondary">(optional)</span></label>
                                <input type="email" class="form-control bg-dark text-light" id="email" name="email" value="<?= Socket\e($emailInput ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control bg-dark text-light" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-info w-100">Sign in</button>
                        </form>
                        <p class="text-center small text-muted mt-3">Use +251911000000 / admin123 (email optional) for sandbox access.</p>
                        <div class="text-center mt-4">
                            <a class="text-info" href="/">Back to map</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
