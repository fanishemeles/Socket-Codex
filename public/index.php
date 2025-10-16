<?php
// path: public/index.php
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

$user = $pdo ? Socket\currentUser($pdo) : Socket\currentUser(null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOCKET &mdash; EV Charger Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-uHM6VbZ9M+1Q8vHhoMkYJYJdC3pohM6+Zf5p3P+4vH0=" crossorigin="">
    <link rel="stylesheet" href="/assets/style.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-XQoYMqMTK8LvdlDXvXO7k6jMgpL9X0w3R1BzQA0+4n8=" crossorigin=""></script>
</head>
<body class="bg-dark text-light">
    <header class="py-3 px-3 border-bottom border-secondary d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h5 mb-0 fw-bold text-info">SOCKET</h1>
            <small class="text-secondary">EV chargers across Ethiopia</small>
        </div>
        <div class="text-end">
            <?php if ($user): ?>
                <div class="small">Welcome, <?= Socket\e($user['name'] ?? ($user['phone'] ?? ($user['email'] ?? 'SOCKET user'))); ?></div>
                <a class="btn btn-sm btn-outline-info mt-2" href="/dashboard.php">Dashboard</a>
            <?php else: ?>
                <a class="btn btn-sm btn-info" href="/login.php">Log in</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="position-relative" style="height: calc(100vh - 120px);">
        <div id="map" class="w-100 h-100 rounded-bottom"></div>
        <div id="station-details" class="position-absolute bottom-0 start-0 end-0 p-3">
            <div class="card bg-secondary bg-opacity-75 text-white shadow">
                <div class="card-body" id="details-content">
                    <h2 class="h5 mb-2">Tap a station marker</h2>
                    <p class="mb-1">See live availability, opening hours, and connector types.</p>
                    <small class="text-warning">Data updates automatically from advertisers and partners.</small>
                </div>
            </div>
        </div>
    </main>

    <nav class="socket-nav">
        <a href="/index.php" class="socket-nav-link active">
            <span class="material-symbols-outlined">map</span>
            <span>Map</span>
        </a>
        <a href="#plan" class="socket-nav-link">
            <span class="material-symbols-outlined">route</span>
            <span>Plan</span>
        </a>
        <a href="<?= $user ? '/dashboard.php' : '/login.php'; ?>" class="socket-nav-link">
            <span class="material-symbols-outlined">account_circle</span>
            <span>Profile</span>
        </a>
    </nav>

    <template id="station-template">
        <div>
            <h2 class="h5 mb-1 text-info"></h2>
            <div class="mb-2 text-light"></div>
            <div class="d-flex gap-2 flex-wrap"></div>
        </div>
    </template>

    <script>
        const statusColors = {
            available: 'success',
            busy: 'warning',
            offline: 'danger'
        };

        const map = L.map('map').setView([9.0108, 38.7613], 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        fetch('/api/stations.php')
            .then(response => response.json())
            .then(data => {
                data.stations.forEach(station => {
                    const marker = L.marker([station.latitude, station.longitude]).addTo(map);
                    marker.on('click', () => updateStationDetails(station));
                });
            })
            .catch(() => {
                document.getElementById('details-content').innerHTML = '<p class="mb-0 text-danger">Unable to load stations. Please try again later.</p>';
            });

        function updateStationDetails(station) {
            const container = document.getElementById('details-content');
            container.innerHTML = '';
            const title = document.createElement('h2');
            title.className = 'h5 mb-1 text-info';
            title.textContent = station.name;

            const address = document.createElement('div');
            address.className = 'mb-2 text-light';
            address.innerHTML = `<strong>${station.city}</strong> &middot; ${station.address}`;

            const statusBadge = document.createElement('span');
            const statusKey = (station.status || 'offline').toLowerCase();
            statusBadge.className = `badge bg-${statusColors[statusKey] || 'secondary'}`;
            statusBadge.textContent = station.status ?? 'Unknown';

            const connectors = document.createElement('span');
            connectors.className = 'badge bg-info text-dark';
            connectors.textContent = station.connectors || 'Type2 · CCS';

            const meta = document.createElement('div');
            meta.className = 'd-flex gap-2 flex-wrap';
            meta.appendChild(statusBadge);
            meta.appendChild(connectors);

            const hours = document.createElement('span');
            hours.className = 'badge bg-secondary text-white';
            hours.textContent = station.hours ? `Hours: ${station.hours}` : 'Hours: 24/7';
            meta.appendChild(hours);

            container.appendChild(title);
            container.appendChild(address);
            container.appendChild(meta);
        }
    </script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@400" />
</body>
</html>
