<?php
header('Content-Type: application/json');
include_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Qasje e paautorizuar']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Get user's municipality
    $stmtUser = $pdo->prepare("SELECT municipality FROM users WHERE id = ?");
    $stmtUser->execute([$user_id]);
    $user = $stmtUser->fetch();
    
    $municipality = $user['municipality'] ?? 'Prishtinë';

    // Fetch active emergencies for user's municipality or national ('All')
    $stmt = $pdo->prepare("
        SELECT id, type, magnitude, municipality, message, countdown_seconds, started_at 
        FROM emergencies 
        WHERE status = 'active' 
          AND (municipality = ? OR municipality = 'All')
        ORDER BY started_at DESC
    ");
    $stmt->execute([$municipality]);
    $alarms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Add calculations (remaining countdown seconds, etc.)
    $current_time = time();
    $processed_alarms = [];
    
    foreach ($alarms as $alarm) {
        $started_timestamp = strtotime($alarm['started_at']);
        $elapsed = $current_time - $started_timestamp;
        $countdown = intval($alarm['countdown_seconds']);
        
        $seconds_remaining = $countdown - $elapsed;
        
        // Let's keep the alarm active on client for up to 90 seconds after it hits 0 
        // to display the "Tërmeti po ndodh" message, then clear it automatically
        if ($elapsed < ($countdown + 90)) {
            $alarm['seconds_remaining'] = $seconds_remaining;
            $alarm['elapsed_seconds'] = $elapsed;
            $processed_alarms[] = $alarm;
        }
    }

    echo json_encode([
        'success' => true,
        'municipality' => $municipality,
        'alarms' => $processed_alarms
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Gabim: ' . $e->getMessage()]);
}
?>
