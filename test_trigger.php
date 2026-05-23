<?php
include_once 'config/db.php';

header('Content-Type: text/plain');
try {
    $citizen_user_id = 11; // Dea Sejdiu (valid user ID)
    $event_id = 5;
    $scheduled_date = date('Y-m-d');
    
    echo "Testing citizen_events insert...\n";
    $stmtInsertEv = $pdo->prepare("
        INSERT INTO citizen_events (user_id, event_id, status, scheduled_date, triggered_at)
        VALUES (?, ?, 'in_progress', ?, NOW())
    ");
    $stmtInsertEv->execute([$citizen_user_id, $event_id, $scheduled_date]);
    $citizen_event_id = $pdo->lastInsertId();
    echo "Success! Event ID: $citizen_event_id\n\n";
    
    echo "Testing citizen_steps insert...\n";
    $stmtSteps = $pdo->prepare("SELECT id FROM action_steps WHERE event_id = ? ORDER BY step_order ASC");
    $stmtSteps->execute([$event_id]);
    $steps = $stmtSteps->fetchAll();
    foreach ($steps as $st) {
        $stmtInsertStep = $pdo->prepare("INSERT INTO citizen_steps (citizen_event_id, step_id, status) VALUES (?, ?, 'pending')");
        $stmtInsertStep->execute([$citizen_event_id, $st['id']]);
    }
    echo "Success! Steps inserted.\n\n";
    
    echo "Testing notifications insert 1...\n";
    $notif_title = "Njoftim Proaktiv (Manual)";
    $notif_message = "Test message";
    $stmtNot = $pdo->prepare("
        INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status)
        VALUES (?, ?, ?, ?, 'system', 'sent')
    ");
    $stmtNot->execute([$citizen_user_id, $citizen_event_id, $notif_title, $notif_message]);
    echo "Success! System notification inserted.\n\n";
    
    echo "Testing notifications insert 2 (SMS)...\n";
    $stmtSms = $pdo->prepare("
        INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status)
        VALUES (?, ?, 'SMS Alert', ?, 'sms', 'sent')
    ");
    $stmtSms->execute([$citizen_user_id, $citizen_event_id, "SMS Alert test"]);
    echo "Success! SMS notification inserted.\n\n";
    
    echo "ALL OK!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
