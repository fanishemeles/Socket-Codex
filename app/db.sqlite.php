<?php
// path: app/db.sqlite.php
declare(strict_types=1);

namespace Socket;

use PDO;
use PDOException;

/**
 * Create a PDO instance connected to an SQLite database file.
 */
function getSqlitePdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $databasePath = getenv('SQLITE_PATH') ?: __DIR__ . '/../storage/socket.sqlite';
    $directory = dirname($databasePath);

    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }

    $dsn = 'sqlite:' . $databasePath;

    try {
        $pdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        throw new PDOException('SQLite connection failed: ' . $e->getMessage(), (int) $e->getCode());
    }

    return $pdo;
}

if (!function_exists(__NAMESPACE__ . '\\query')) {
    /**
     * Wrapper matching the MySQL helper signature.
     */
    function query(PDO $pdo, string $sql, array $params = []): \PDOStatement
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }
}
