<?php
header('Content-Type: application/json');
session_start();

include_once '../config/db.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    echo json_encode(['success' => false, 'message' => 'Qasje e paautorizuar.']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get Input parameters
$citizen_step_id = isset($_POST['citizen_step_id']) ? intval($_POST['citizen_step_id']) : 0;
$status = isset($_POST['status']) && $_POST['status'] === 'completed' ? 'completed' : 'pending';
$citizen_event_id = isset($_POST['citizen_event_id']) ? intval($_POST['citizen_event_id']) : 0;

if (!$citizen_step_id || !$citizen_event_id) {
    echo json_encode(['success' => false, 'message' => 'Kredencialet apo parametrat mungojnë.']);
    exit;
}

try {
    // 1. Security Check: Verify that the citizen event belongs to the logged-in user
    $stmtCheck = $pdo->prepare("SELECT id FROM citizen_events WHERE id = ? AND user_id = ?");
    $stmtCheck->execute([$citizen_event_id, $user_id]);
    $eventOwner = $stmtCheck->fetch();

    if (!$eventOwner) {
        echo json_encode(['success' => false, 'message' => 'Nuk keni autorizim për këtë ngjarje.']);
        exit;
    }

    // 2. Update the specific step status
    $stmtUpdate = $pdo->prepare("UPDATE citizen_steps SET status = ? WHERE id = ? AND citizen_event_id = ?");
    $stmtUpdate->execute([$status, $citizen_step_id, $citizen_event_id]);

    // 3. Recalculate progress for this event
    $stmtProgress = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            COUNT(*) as total
        FROM citizen_steps 
        WHERE citizen_event_id = ?
    ");
    $stmtProgress->execute([$citizen_event_id]);
    $prog = $stmtProgress->fetch();

    $completed = intval($prog['completed']);
    $total = intval($prog['total']);
    $percent = $total > 0 ? round(($completed / $total) * 100) : 0;

    // 4. Update parent citizen_events table based on progress
    if ($percent === 100) {
        $stmtEventUpdate = $pdo->prepare("UPDATE citizen_events SET status = 'completed', completed_at = NOW() WHERE id = ?");
        $stmtEventUpdate->execute([$citizen_event_id]);
    } else {
        $stmtEventUpdate = $pdo->prepare("UPDATE citizen_events SET status = 'in_progress', completed_at = NULL WHERE id = ?");
        $stmtEventUpdate->execute([$citizen_event_id]);
    }

    // Return successful payload
    echo json_encode([
        'success' => true,
        'percent' => $percent,
        'completed' => $completed,
        'total' => $total,
        'message' => 'Hapi u përditësua me sukses.'
    ]);
    exit;

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Gabim në databazë: ' . $e->getMessage()]);
    exit;
}
?>
