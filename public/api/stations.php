<?php
// path: public/api/stations.php
declare(strict_types=1);


require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/db.sqlite.php';

header('Content-Type: application/json');

$stations = [];
$error = null;

try {
    $pdo = Socket\getPdo();
    $stmt = $pdo->query('SELECT id, name, city, address, latitude, longitude, status, connectors, hours FROM stations ORDER BY name');
    $stations = $stmt->fetchAll();
} catch (\Throwable $mysqlException) {
    $error = $mysqlException;
}

if (empty($stations)) {
    try {
        $sqlite = Socket\getSqlitePdo();
        $stmt = $sqlite->query('SELECT id, name, city, address, latitude, longitude, status, connectors, hours FROM stations ORDER BY name');
        $stations = $stmt->fetchAll();
    } catch (\Throwable $sqliteException) {
        $error = $sqliteException;
    }
}

if (empty($stations)) {
    $stations = [
        [
            'id' => 1,
            'name' => 'Bole Lemi Charging Hub',
            'city' => 'Addis Ababa',
            'address' => 'Bole Lemi Industrial Park, Addis Ababa',
            'latitude' => 8.9463,
            'longitude' => 38.7897,
            'status' => 'available',
            'connectors' => 'CCS2 · Type2',
            'hours' => '24/7',
        ],
        [
            'id' => 2,
            'name' => 'Friendship City Center Supercharger',
            'city' => 'Addis Ababa',
            'address' => 'Friendship Building, Bole Medhanialem',
            'latitude' => 8.9885,
            'longitude' => 38.7891,
            'status' => 'busy',
            'connectors' => 'CHAdeMO · CCS2',
            'hours' => '06:00 - 23:00',
        ],
        [
            'id' => 3,
            'name' => 'Awash Bank HQ Charging Plaza',
            'city' => 'Addis Ababa',
            'address' => 'Mexico Square, Kirkos Subcity',
            'latitude' => 9.0108,
            'longitude' => 38.7613,
            'status' => 'offline',
            'connectors' => 'Type2',
            'hours' => '08:00 - 20:00',
        ],
    ];
}

echo json_encode([
    'status' => empty($error) ? 'ok' : 'partial',
    'stations' => array_map(static function (array $station): array {
        return [
            'id' => (int) $station['id'],
            'name' => $station['name'],
            'city' => $station['city'],
            'address' => $station['address'],
            'latitude' => (float) $station['latitude'],
            'longitude' => (float) $station['longitude'],
            'status' => $station['status'],
            'connectors' => $station['connectors'],
            'hours' => $station['hours'],
        ];
    }, $stations),
    'error' => $error ? $error->getMessage() : null,
]);
