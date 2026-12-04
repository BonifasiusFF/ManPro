<?php
// Automated Database Installer for SEBAYA

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    echo "Connecting to MySQL server...\n";
    $pdo = new PDO("mysql:host=$host", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    echo "Running schema.sql...\n";
    $schemaSql = file_get_contents(__DIR__ . '/database/schema.sql');
    $pdo->exec($schemaSql);
    echo "Schema imported successfully!\n";

    echo "Running seed.sql...\n";
    $seedSql = file_get_contents(__DIR__ . '/database/seed.sql');
    $pdo->exec($seedSql);
    echo "Seed data inserted successfully!\n";

    echo "Database setup completed successfully for db_sebaya!\n";
} catch (Exception $e) {
    echo "Error during setup: " . $e->getMessage() . "\n";
    exit(1);
}

