
<?php

/**
 * AIS Database Seeder Runner
 */

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

require_once __DIR__ . '/RoleSeeder.php';
require_once __DIR__ . '/AdminSeeder.php';

echo "Starting AIS database seeding...\n";

try {
    $db = \Database::connect();

    $db->beginTransaction();

    $roleSeeder = new \RoleSeeder($db);
    $roleSeeder->run();

    $adminSeeder = new \AdminSeeder($db);
    $adminSeeder->run();

    $db->commit();

    echo "\nAIS database seeding completed successfully.\n";

} catch (Throwable $e) {

    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }

    fwrite(STDERR, "\nSeeding failed: " . $e->getMessage() . "\n");

    exit(1);
}
