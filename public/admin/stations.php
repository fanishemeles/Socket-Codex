<?php
// path: public/admin/stations.php
declare(strict_types=1);

require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/db.sqlite.php';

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

Socket\requireAdmin($pdo);

$stations = [];

if (!$pdo instanceof PDO) {
    Socket\setFlash('error', 'Database connection unavailable. Station management is offline.');
} else {
    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Socket\requirePostWithCsrf();
            $action = $_POST['action'] ?? '';

            if ($action === 'create') {
                $sql = 'INSERT INTO stations (name, city, address, latitude, longitude, status, connectors, hours) VALUES (:name, :city, :address, :latitude, :longitude, :status, :connectors, :hours)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'name' => trim((string) $_POST['name']),
                    'city' => trim((string) $_POST['city']),
                    'address' => trim((string) $_POST['address']),
                    'latitude' => (float) $_POST['latitude'],
                    'longitude' => (float) $_POST['longitude'],
                    'status' => trim((string) $_POST['status']),
                    'connectors' => trim((string) $_POST['connectors']),
                    'hours' => trim((string) $_POST['hours']),
                ]);
                Socket\setFlash('success', 'Station created successfully.');
            } elseif ($action === 'update') {
                $sql = 'UPDATE stations SET name = :name, city = :city, address = :address, latitude = :latitude, longitude = :longitude, status = :status, connectors = :connectors, hours = :hours WHERE id = :id';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'id' => (int) $_POST['id'],
                    'name' => trim((string) $_POST['name']),
                    'city' => trim((string) $_POST['city']),
                    'address' => trim((string) $_POST['address']),
                    'latitude' => (float) $_POST['latitude'],
                    'longitude' => (float) $_POST['longitude'],
                    'status' => trim((string) $_POST['status']),
                    'connectors' => trim((string) $_POST['connectors']),
                    'hours' => trim((string) $_POST['hours']),
                ]);
                Socket\setFlash('success', 'Station updated successfully.');
            } elseif ($action === 'delete') {
                $sql = 'DELETE FROM stations WHERE id = :id';
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['id' => (int) $_POST['id']]);
                Socket\setFlash('success', 'Station deleted successfully.');
            }

            Socket\redirect('/admin/stations.php');
        }
    } catch (\Throwable $e) {
        Socket\setFlash('error', 'Action failed: ' . $e->getMessage());
        Socket\redirect('/admin/stations.php');
    }

    try {
        $stations = $pdo->query('SELECT * FROM stations ORDER BY created_at DESC')->fetchAll();
    } catch (\Throwable $e) {
        $stations = [];
    }
}

$successMessage = Socket\getFlash('success');
$errorMessage = Socket\getFlash('error');
$csrf = Socket\csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Stations &mdash; SOCKET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body class="bg-dark text-light">
    <header class="py-3 px-3 border-bottom border-secondary d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h5 mb-0 fw-bold text-info">Station Directory</h1>
            <small class="text-secondary">Create, update, and retire EV chargers.</small>
        </div>
        <div class="text-end">
            <a class="btn btn-sm btn-outline-light" href="/dashboard.php">Back to dashboard</a>
        </div>
    </header>

    <main class="container py-4">
        <?php if ($successMessage): ?>
            <div class="alert alert-success"><?= Socket\e($successMessage); ?></div>
        <?php endif; ?>
        <?php if ($errorMessage): ?>
            <div class="alert alert-danger"><?= Socket\e($errorMessage); ?></div>
        <?php endif; ?>

        <?php if (!$pdo instanceof PDO): ?>
            <div class="alert alert-warning">A database connection is required to manage stations. Please configure MySQL or SQLite.</div>
        <?php else: ?>
            <section class="card bg-secondary text-white shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5 text-info mb-3">Add new station</h2>
                    <form method="POST" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= Socket\e($csrf); ?>">
                        <input type="hidden" name="action" value="create">
                        <div class="col-12 col-md-6">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control bg-dark text-light" required>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control bg-dark text-light" required>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select bg-dark text-light" required>
                                <option value="available">Available</option>
                                <option value="busy">Busy</option>
                                <option value="offline">Offline</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control bg-dark text-light" placeholder="Street, landmark" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">Latitude</label>
                            <input type="number" step="0.000001" name="latitude" class="form-control bg-dark text-light" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">Longitude</label>
                            <input type="number" step="0.000001" name="longitude" class="form-control bg-dark text-light" required>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">Connectors</label>
                            <input type="text" name="connectors" class="form-control bg-dark text-light" placeholder="CCS, Type2" required>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">Hours</label>
                            <input type="text" name="hours" class="form-control bg-dark text-light" placeholder="24/7" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-info">Create station</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card bg-secondary text-white shadow-sm">
                <div class="card-body">
                    <h2 class="h5 text-info mb-3">Existing stations</h2>
                    <?php if (empty($stations)): ?>
                        <p class="text-warning mb-0">No stations yet. Add one using the form above to populate the live map.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>City</th>
                                        <th>Status</th>
                                        <th>Coordinates</th>
                                        <th>Connectors</th>
                                        <th>Hours</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stations as $station): ?>
                                        <tr>
                                            <td><?= Socket\e($station['name']); ?></td>
                                            <td><?= Socket\e($station['city']); ?></td>
                                            <td><span class="badge bg-<?= $station['status'] === 'available' ? 'success' : ($station['status'] === 'busy' ? 'warning' : 'secondary'); ?> text-uppercase"><?= Socket\e($station['status']); ?></span></td>
                                            <td><code><?= Socket\e($station['latitude']); ?>, <?= Socket\e($station['longitude']); ?></code></td>
                                            <td><?= Socket\e($station['connectors']); ?></td>
                                            <td><?= Socket\e($station['hours']); ?></td>
                                            <td class="text-end">
                                                <button class="btn btn-sm btn-outline-info" type="button" data-bs-toggle="collapse" data-bs-target="#edit-<?= (int) $station['id']; ?>">Edit</button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this station?');">
                                                    <input type="hidden" name="csrf_token" value="<?= Socket\e($csrf); ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int) $station['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                        <tr class="collapse" id="edit-<?= (int) $station['id']; ?>">
                                            <td colspan="7">
                                                <form method="POST" class="row g-3">
                                                    <input type="hidden" name="csrf_token" value="<?= Socket\e($csrf); ?>">
                                                    <input type="hidden" name="action" value="update">
                                                    <input type="hidden" name="id" value="<?= (int) $station['id']; ?>">
                                                    <div class="col-12 col-md-4">
                                                        <label class="form-label">Name</label>
                                                        <input type="text" name="name" class="form-control bg-dark text-light" value="<?= Socket\e($station['name']); ?>" required>
                                                    </div>
                                                    <div class="col-12 col-md-2">
                                                        <label class="form-label">City</label>
                                                        <input type="text" name="city" class="form-control bg-dark text-light" value="<?= Socket\e($station['city']); ?>" required>
                                                    </div>
                                                    <div class="col-12 col-md-2">
                                                        <label class="form-label">Status</label>
                                                        <select name="status" class="form-select bg-dark text-light" required>
                                                            <option value="available" <?= $station['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                                                            <option value="busy" <?= $station['status'] === 'busy' ? 'selected' : ''; ?>>Busy</option>
                                                            <option value="offline" <?= $station['status'] === 'offline' ? 'selected' : ''; ?>>Offline</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label">Address</label>
                                                        <input type="text" name="address" class="form-control bg-dark text-light" value="<?= Socket\e($station['address']); ?>" required>
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <label class="form-label">Latitude</label>
                                                        <input type="number" step="0.000001" name="latitude" class="form-control bg-dark text-light" value="<?= Socket\e($station['latitude']); ?>" required>
                                                    </div>
                                                    <div class="col-6 col-md-2">
                                                        <label class="form-label">Longitude</label>
                                                        <input type="number" step="0.000001" name="longitude" class="form-control bg-dark text-light" value="<?= Socket\e($station['longitude']); ?>" required>
                                                    </div>
                                                    <div class="col-12 col-md-2">
                                                        <label class="form-label">Connectors</label>
                                                        <input type="text" name="connectors" class="form-control bg-dark text-light" value="<?= Socket\e($station['connectors']); ?>" required>
                                                    </div>
                                                    <div class="col-12 col-md-2">
                                                        <label class="form-label">Hours</label>
                                                        <input type="text" name="hours" class="form-control bg-dark text-light" value="<?= Socket\e($station['hours']); ?>" required>
                                                    </div>
                                                    <div class="col-12">
                                                        <button type="submit" class="btn btn-info">Save changes</button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
