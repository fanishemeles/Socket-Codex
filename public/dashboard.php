<?php
// path: public/dashboard.php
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

$user = Socket\requireAuth($pdo);

$stationCount = 0;
$availableCount = 0;
$paymentsCount = 0;

if ($pdo instanceof PDO) {
    try {
        $stationCount = (int) $pdo->query('SELECT COUNT(*) FROM stations')->fetchColumn();
        $availableCount = (int) $pdo->query("SELECT COUNT(*) FROM stations WHERE status = 'available'")->fetchColumn();
        $paymentsCount = (int) $pdo->query('SELECT COUNT(*) FROM payments')->fetchColumn();
    } catch (\Throwable $e) {
        $stationCount = $stationCount ?: 0;
        $availableCount = $availableCount ?: 0;
        $paymentsCount = $paymentsCount ?: 0;
    }
}

$successMessage = Socket\getFlash('success');
$errorMessage = Socket\getFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard &mdash; SOCKET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body class="bg-dark text-light">
    <header class="py-3 px-3 border-bottom border-secondary d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h5 mb-0 fw-bold text-info">SOCKET Dashboard</h1>
            <small class="text-secondary">Plan, publish, and monitor EV chargers.</small>
        </div>
        <div class="text-end">
            <div class="small text-muted">
                Logged in as <?= Socket\e($user['phone'] ?? 'Unknown'); ?>
                <?php if (!empty($user['email'])): ?>
                    <span class="text-secondary">&middot; <?= Socket\e($user['email']); ?></span>
                <?php endif; ?>
            </div>
            <a class="btn btn-sm btn-outline-info mt-2" href="/logout.php">Sign out</a>
        </div>
    </header>

    <main class="container py-4">
        <?php if ($successMessage): ?>
            <div class="alert alert-success"><?= Socket\e($successMessage); ?></div>
        <?php endif; ?>
        <?php if ($errorMessage): ?>
            <div class="alert alert-danger"><?= Socket\e($errorMessage); ?></div>
        <?php endif; ?>

        <section class="row g-3 mb-4">
            <article class="col-12 col-md-4">
                <div class="card bg-secondary text-white h-100 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted">Chargers</h2>
                        <p class="display-6 fw-bold text-info mb-0"><?= $stationCount; ?></p>
                        <small>Total stations in the network.</small>
                    </div>
                </div>
            </article>
            <article class="col-12 col-md-4">
                <div class="card bg-secondary text-white h-100 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted">Available Now</h2>
                        <p class="display-6 fw-bold text-success mb-0"><?= $availableCount; ?></p>
                        <small>Stations ready for charging.</small>
                    </div>
                </div>
            </article>
            <article class="col-12 col-md-4">
                <div class="card bg-secondary text-white h-100 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted">Payments Logged</h2>
                        <p class="display-6 fw-bold text-warning mb-0"><?= $paymentsCount; ?></p>
                        <small>Transactions recorded via Chapa.</small>
                    </div>
                </div>
            </article>
        </section>

        <section class="card bg-secondary text-white shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5 text-info">Quick Actions</h2>
                <div class="d-flex flex-column gap-2">
                    <a class="btn btn-outline-info" href="/admin/stations.php">Manage charging stations</a>
                    <a class="btn btn-outline-light" href="/">View live map</a>
                </div>
            </div>
        </section>

        <section class="card bg-secondary text-white shadow-sm">
            <div class="card-body">
                <h2 class="h5 text-info">Latest Updates</h2>
                <p class="mb-0">Publishers can promote stations with dynamic pricing, while advertisers unlock brand placements through SOCKET Ad Studio. Administrators approve new locations instantly.</p>
            </div>
        </section>
    </main>

    <nav class="socket-nav">
        <a href="/index.php" class="socket-nav-link">
            <span class="material-symbols-outlined">map</span>
            <span>Map</span>
        </a>
        <a href="/dashboard.php" class="socket-nav-link active">
            <span class="material-symbols-outlined">analytics</span>
            <span>Plan</span>
        </a>
        <a href="/dashboard.php" class="socket-nav-link">
            <span class="material-symbols-outlined">account_circle</span>
            <span>Profile</span>
        </a>
    </nav>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@400" />
</body>
</html>
