
<?php

/**
 * AIS Database Migration Runner
 *
 * Runs pending database migrations only once.
 */

if (PHP_SAPI !== 'cli') {
    exit("Migrations can only be executed through the terminal.\n");
}

// Define project root.
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Load AIS bootstrap and autoloader.
require_once BASE_PATH . '/bootstrap/app.php';

try {
    // Connect using the existing AIS database connection.
    $db = Database::connect();

    // Create migration tracking table.
    $db->exec("
        CREATE TABLE IF NOT EXISTS migrations (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            batch INT NOT NULL,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Get already executed migrations.
    $applied = $db->query("
        SELECT migration FROM migrations
    ")->fetchAll(PDO::FETCH_COLUMN);

    // Determine next batch number.
    $batch = (int) $db->query("
        SELECT COALESCE(MAX(batch), 0) + 1
        FROM migrations
    ")->fetchColumn();

    // Locate migration files.
    $migrationDirectory = BASE_PATH . '/database/migrations';
    $migrationFiles = glob($migrationDirectory . '/*.php');

    if ($migrationFiles === false) {
        throw new RuntimeException("Unable to read migrations directory.");
    }

    sort($migrationFiles);

    if (empty($migrationFiles)) {
        echo "No migration files found.\n";
        exit(0);
    }

    $executedCount = 0;

    foreach ($migrationFiles as $file) {

        $migrationName = basename($file);

        // Skip migrations already recorded.
        if (in_array($migrationName, $applied, true)) {
            echo "[SKIPPED] {$migrationName}\n";
            continue;
        }

        echo "[RUNNING] {$migrationName}\n";

        // Load migration callback.
        $migration = require $file;

        if (!is_callable($migration)) {
            throw new RuntimeException(
                "Migration must return a callable: {$migrationName}"
            );
        }

        // Execute migration.
        $migration($db);

        // Record successful migration.
        $statement = $db->prepare("
            INSERT INTO migrations (migration, batch)
            VALUES (:migration, :batch)
        ");

        $statement->execute([
            ':migration' => $migrationName,
            ':batch' => $batch
        ]);

        echo "[SUCCESS] {$migrationName}\n";

        $executedCount++;
    }

    echo "\nMigration process completed.\n";
    echo "New migrations executed: {$executedCount}\n";

} catch (Throwable $e) {

    echo "\n[MIGRATION ERROR]\n";
    echo $e->getMessage() . "\n";

    exit(1);
}
