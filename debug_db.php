<?php
include_once 'config/db.php';

$out = "";
try {
    foreach (['users', 'notifications', 'citizen_events', 'citizen_steps', 'user_documents'] as $table) {
        $out .= "=== TABLE: $table ===\n";
        $stmt = $pdo->query("DESCRIBE `$table`");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $out .= "Field: {$row['Field']} | Type: {$row['Type']} | Null: {$row['Null']} | Key: {$row['Key']} | Default: {$row['Default']}\n";
        }
        $out .= "\n";
    }
} catch (Exception $e) {
    $out .= "Error: " . $e->getMessage() . "\n";
}

file_put_contents('debug_output.txt', $out);
echo "Done";
