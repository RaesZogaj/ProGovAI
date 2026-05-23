<?php
session_start();
header('Content-Type: application/json');

include_once '../config/db.php';
include_once '../config/email.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    echo json_encode(['success' => false, 'message' => 'Qasje e paautorizuar.']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get POST parameters
$document_type = $_POST['document_type'] ?? '';
$vaccine_name = $_POST['vaccine_name'] ?? '';
$vaccination_date = $_POST['vaccination_date'] ?? '';
$child_id = isset($_POST['child_id']) ? intval($_POST['child_id']) : 0;

if (empty($document_type) || empty($vaccine_name) || empty($vaccination_date)) {
    echo json_encode(['success' => false, 'message' => 'Ju lutem plotësoni të gjitha fushat.']);
    exit;
}

if ($document_type !== 'vaksinim_femijes' && $document_type !== 'vaksinim_kafshve') {
    echo json_encode(['success' => false, 'message' => 'Lloj i pavlefshëm i vaksinimit.']);
    exit;
}

try {
    // 1. Fetch user email
    $stmtUser = $pdo->prepare("SELECT email, full_name FROM users WHERE id = ?");
    $stmtUser->execute([$user_id]);
    $user = $stmtUser->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Qytetari nuk u gjet.']);
        exit;
    }

    $target_user_id = $user_id;
    $target_name = $user['full_name'];
    
    if ($document_type === 'vaksinim_femijes') {
        if ($child_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Ju lutem zgjedhni fëmijën për vaksinim.']);
            exit;
        }
        
        // Verify child belongs to parent
        $stmtChild = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND parent_id = ?");
        $stmtChild->execute([$child_id, $user_id]);
        $child = $stmtChild->fetch();
        if (!$child) {
            echo json_encode(['success' => false, 'message' => 'Fëmija nuk ekziston ose nuk është i lidhur me këtë llogari.']);
            exit;
        }
        $target_user_id = $child['id'];
        $target_name = $child['full_name'];
    }

    // 2. Determine expiration date (vaccines are active for 1 year)
    $next_due_date = date('Y-m-d', strtotime($vaccination_date . ' + 1 year'));
    $doc_name = ($document_type === 'vaksinim_femijes') ? "Vaksinimi i Fëmijës ({$target_name})" : 'Vaksinimi i Kafshëve';
    $add_info = "Lloji: {$vaccine_name} | Kryer më: " . date('d.m.Y', strtotime($vaccination_date));

    // Check if a document record already exists for this target user and vaccine type
    $stmtCheck = $pdo->prepare("SELECT id FROM user_documents WHERE user_id = ? AND document_type = ?");
    $stmtCheck->execute([$target_user_id, $document_type]);
    $existing = $stmtCheck->fetch();

    if ($existing) {
        // Update existing record
        $stmtUpdate = $pdo->prepare("
            UPDATE user_documents 
            SET expiry_date = ?, status = 'Active', additional_info = ?, document_name = ?
            WHERE id = ?
        ");
        $stmtUpdate->execute([$next_due_date, $add_info, $doc_name, $existing['id']]);
    } else {
        // Insert new record
        $stmtInsert = $pdo->prepare("
            INSERT INTO user_documents (user_id, document_type, document_name, document_number, expiry_date, status, additional_info)
            VALUES (?, ?, ?, ?, ?, 'Active', ?)
        ");
        $doc_number = ($document_type === 'vaksinim_femijes') ? 'VAK-BABY-' . rand(1000, 9999) : 'PET-' . rand(1000, 9999);
        $stmtInsert->execute([$target_user_id, $document_type, $doc_name, $doc_number, $next_due_date, $add_info]);
    }

    // 3. Add a system notification
    $notif_title = ($document_type === 'vaksinim_femijes') ? "Regjistrimi i Vaksinimit për {$target_name}: {$vaccine_name}" : "Regjistrimi i Vaksinimit: {$vaccine_name}";
    $notif_msg = ($document_type === 'vaksinim_femijes') ? "Vaksinimi për fëmijën {$target_name} u regjistrua me sukses më " . date('d.m.Y', strtotime($vaccination_date)) . ". Doza e radhës pas 1 viti: " . date('d.m.Y', strtotime($next_due_date)) . "." : "Vaksinimi u regjistrua me sukses më " . date('d.m.Y', strtotime($vaccination_date)) . ". Doza e radhës pas 1 viti: " . date('d.m.Y', strtotime($next_due_date)) . ".";
    
    $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, channel, status, sent_at) VALUES (?, ?, ?, 'system', 'sent', NOW())");
    $stmtNotif->execute([$user_id, $notif_title, $notif_msg]);

    // 4. Send email confirmation to the citizen
    $email_subject = "e-Kosova Proaktive - Konfirmim i Vaksinimit (" . htmlspecialchars($vaccine_name) . ")";
    $child_row_html = ($document_type === 'vaksinim_femijes') ? "
        <tr>
            <td style='padding: 5px 0; font-size: 13px; color: #64748b; font-weight: bold; text-transform: uppercase;'>Për Fëmijën:</td>
            <td style='padding: 5px 0; font-size: 14px; font-weight: bold; color: #1e3a8a;'>" . htmlspecialchars($target_name) . "</td>
        </tr>
    " : "";
    
    $email_body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background-color: #ffffff;'>
            <div style='text-align: center; border-bottom: 2px solid #1E3A8A; padding-bottom: 15px; margin-bottom: 20px;'>
                <h2 style='color: #1E3A8A; margin: 0;'>REPUBLIKA E KOSOVËS</h2>
                <p style='color: #FFC72C; font-weight: bold; margin: 5px 0 0; text-transform: uppercase;'>Konfirmim i Vaksinimit Proaktiv</p>
            </div>
            
            <p>I/E nderuar <strong>" . htmlspecialchars($user['full_name']) . "</strong>,</p>
            
            <p>Ju njoftojmë se vaksinimi i kryer është regjistruar me sukses në bazën e të dhënave shtetërore proaktive përmes portalit <strong>e-Kosova</strong>.</p>
            
            <div style='background-color: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #10B981; margin: 20px 0;'>
                <table style='width: 100%; border-collapse: collapse;'>
                    {$child_row_html}
                    <tr>
                        <td style='padding: 5px 0; font-size: 13px; color: #64748b; font-weight: bold; text-transform: uppercase;'>Lloji i Vaksinës:</td>
                        <td style='padding: 5px 0; font-size: 14px; font-weight: bold; color: #0f172a;'>" . htmlspecialchars($vaccine_name) . "</td>
                    </tr>
                    <tr>
                        <td style='padding: 5px 0; font-size: 13px; color: #64748b; font-weight: bold; text-transform: uppercase;'>Data e Administrimit:</td>
                        <td style='padding: 5px 0; font-size: 14px; font-weight: bold; color: #0f172a;'>" . date('d.m.Y', strtotime($vaccination_date)) . "</td>
                    </tr>
                    <tr>
                        <td style='padding: 5px 0; font-size: 13px; color: #64748b; font-weight: bold; text-transform: uppercase;'>Data e Radhës (Skadimi):</td>
                        <td style='padding: 5px 0; font-size: 14px; font-weight: bold; color: #ef4444;'>" . date('d.m.Y', strtotime($next_due_date)) . " (Pas 1 viti)</td>
                    </tr>
                    <tr>
                        <td style='padding: 5px 0; font-size: 13px; color: #64748b; font-weight: bold; text-transform: uppercase;'>Kategoria:</td>
                        <td style='padding: 5px 0; font-size: 14px; font-weight: bold; color: #1e3a8a;'>" . ($document_type === 'vaksinim_femijes' ? 'Fëmijët U-18 (QKMF)' : 'Kafshët shtëpiake (AUV)') . "</td>
                    </tr>
                </table>
            </div>
            
            <p style='font-size: 12px; color: #64748b;'>Sistemi e-Kosova do t'ju njoftojë automatikisht me email 30 ditë, 15 ditë dhe 7 ditë para skadimit të këtij afati për të kryer vaksinimin e radhës.</p>
            
            <hr style='border: 0; border-top: 1px solid #e2e8f0; margin: 25px 0;' />
            
            <p style='font-size: 10px; color: #94a3b8; text-align: center; margin: 0;'>
                Ky është një email i gjeneruar automatikisht nga platforma e-Kosova Proaktive.<br />
                Agjencia e Shoqërisë së Informacionit (ASHI) &copy; " . date('Y') . "
            </p>
        </div>
    ";

    sendEmail($user['email'], $email_subject, $email_body);

    echo json_encode([
        'success' => true, 
        'message' => 'Vaksinimi u regjistrua me sukses! Email-i i konfirmimit u dërgua te ' . htmlspecialchars($user['email']) . '.'
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Gabim gjatë regjistrimit: ' . $e->getMessage()]);
}
?>
