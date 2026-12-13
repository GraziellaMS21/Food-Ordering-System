<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;

try {
    $pdo = Database::connection();
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    echo "Connecting to database via PDO (Host: {$host})...\n";

    // 1. If a specific SQL file is passed as argument, execute that file
    if ($argc > 1) {
        $file = $argv[1];
        if (!file_exists($file)) {
            $file = __DIR__ . '/' . ltrim($argv[1], '/\\');
        }
        if (!file_exists($file)) {
            echo " [ERROR] SQL file not found: {$argv[1]}\n";
            exit(1);
        }
        echo "Executing: {$file}...\n";
        $pdo->exec(file_get_contents($file));
        echo " [OK] Executed successfully.\n";
        exit(0);
    }

    // 2. Run migration_cashier.sql if not already applied
    $migrationFile = __DIR__ . '/migration_cashier.sql';
    if (file_exists($migrationFile)) {
        // Check if cash_received column already exists in orders
        $checkCol = $pdo->query("
            SELECT COUNT(*) 
            FROM information_schema.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
              AND TABLE_NAME = 'orders' 
              AND COLUMN_NAME = 'cash_received'
        ")->fetchColumn();

        if ((int) $checkCol === 0) {
            echo "Running migration: migration_cashier.sql...\n";
            $pdo->exec(file_get_contents($migrationFile));
            echo " [OK] migration_cashier.sql completed.\n";
        } else {
            echo " [SKIP] migration_cashier.sql (columns already exist in 'orders').\n";
        }
    }

    // 3. Run seeder
    $seedFile = __DIR__ . '/seed.sql';
    if (file_exists($seedFile)) {
        echo "Running seeder: seed.sql...\n";
        $pdo->exec(file_get_contents($seedFile));
        echo " [OK] seed.sql completed.\n";
    }

    echo "\nAll migrations and seeders executed successfully!\n";
} catch (PDOException $e) {
    echo " [ERROR] " . $e->getMessage() . "\n";
    exit(1);
}
