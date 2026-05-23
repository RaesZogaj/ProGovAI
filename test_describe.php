<?php
include_once 'config/db.php';
header('Content-Type: text/plain');

try {
    foreach (['users', 'notifications', 'citizen_events', 'citizen_steps', 'user_documents'] as $table) {
        echo "=== TABLE: $table ===\n";
        $stmt = $pdo->query("DESCRIBE `$table`");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "Field: {$row['Field']} | Type: {$row['Type']} | Null: {$row['Null']} | Key: {$row['Key']} | Default: {$row['Default']}\n";
        }
        echo "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
