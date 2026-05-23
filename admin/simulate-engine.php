<?php
include_once '../config/db.php';
include_once '../config/email.php';

// Access Control - Admin or Officer only or script execution
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'officer'])) {
    echo "<div class='text-red-500 font-bold'>[GABIM] Qasje e paautorizuar.</div>";
    exit;
}

$timestamp = date('H:i:s');
$output = [];
$output[] = "<div class='text-slate-400 font-sans'><span class='text-slate-500'>[$timestamp]</span> Nisja e skanimit proaktiv të bazës së të dhënave...</div>";

try {
    // Fetch all active life events
    $stmtEvents = $pdo->query("SELECT * FROM life_events WHERE status = 'active' ORDER BY id ASC");
    $active_events = $stmtEvents->fetchAll();
    
    $triggered_count = 0;
    $notifications_count = 0;

    foreach ($active_events as $event) {
        $event_id = intval($event['id']);
        $title = $event['title'];
        $trigger_type = $event['trigger_type'];
        $trigger_value = intval($event['trigger_value']);
        
        $output[] = "<div class='text-indigo-400 font-bold mt-2'><i class='fa-solid fa-gears mr-1'></i> Kontrollimi i rregullës: \"$title\" (Trigeri: " . strtoupper($trigger_type) . ", Vlera: $trigger_value)</div>";
        
        $citizens_to_trigger = [];
        
        if ($trigger_type === 'age') {
            // Check citizens who turn 18 or 65 in the range of -90 days to +30 days
            $stmt = $pdo->prepare("
                SELECT u.*, DATE_ADD(u.birth_date, INTERVAL ? YEAR) AS event_date
                FROM users u
                WHERE u.role = 'citizen'
                  AND DATE_ADD(u.birth_date, INTERVAL ? YEAR) BETWEEN DATE_SUB(CURDATE(), INTERVAL 90 DAY) AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                  AND NOT EXISTS (
                      SELECT 1 FROM citizen_events ce 
                      WHERE ce.user_id = u.id AND ce.event_id = ?
                  )
            ");
            $stmt->execute([$trigger_value, $trigger_value, $event_id]);
            $citizens_to_trigger = $stmt->fetchAll();
            
        } elseif ($trigger_type === 'expiry') {
            // Check citizens whose ID card expires in the next trigger_value days
            $stmt = $pdo->prepare("
                SELECT u.*, u.id_expiry_date AS event_date
                FROM users u
                WHERE u.role = 'citizen'
                  AND u.id_expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
                  AND NOT EXISTS (
                      SELECT 1 FROM citizen_events ce 
                      WHERE ce.user_id = u.id AND ce.event_id = ?
                  )
            ");
            $stmt->execute([$trigger_value, $event_id]);
            $citizens_to_trigger = $stmt->fetchAll();
            
        } elseif ($trigger_type === 'date_match') {
            // Check citizens with business registration date who do not have this event triggered
            $stmt = $pdo->prepare("
                SELECT u.*, u.business_registration_date AS event_date
                FROM users u
                WHERE u.role = 'citizen'
                  AND u.business_registration_date IS NOT NULL
                  AND NOT EXISTS (
                      SELECT 1 FROM citizen_events ce 
                      WHERE ce.user_id = u.id AND ce.event_id = ?
                  )
            ");
            $stmt->execute([$event_id]);
            $citizens_to_trigger = $stmt->fetchAll();
        }
        
        if (empty($citizens_to_trigger)) {
            $output[] = "<div class='text-slate-500 pl-4 text-[11px]'><i class='fa-solid fa-circle-minus mr-1'></i> Nuk u detektua asnjë rast i ri që kualifikohet.</div>";
        } else {
            foreach ($citizens_to_trigger as $citizen) {
                $user_id = intval($citizen['id']);
                $full_name = $citizen['full_name'];
                $personal_number = $citizen['personal_number'];
                $email = $citizen['email'];
                $phone = $citizen['phone'];
                $event_date = $citizen['event_date'] ?? date('Y-m-d');
                
                $output[] = "<div class='text-slate-300 pl-4 text-xs font-semibold'><i class='fa-solid fa-user-clock mr-1 text-rksGold'></i> Qytetari: $full_name ($personal_number) - Kualifikohet më: " . formatDateAl($event_date) . "</div>";
                
                // Trigger citizen event
                $stmtInsertEv = $pdo->prepare("
                    INSERT INTO citizen_events (user_id, event_id, status, scheduled_date, triggered_at)
                    VALUES (?, ?, 'in_progress', ?, NOW())
                ");
                $stmtInsertEv->execute([$user_id, $event_id, $event_date]);
                $citizen_event_id = $pdo->lastInsertId();
                
                // Insert corresponding checklist steps
                $stmtSteps = $pdo->prepare("SELECT id FROM action_steps WHERE event_id = ? ORDER BY step_order ASC");
                $stmtSteps->execute([$event_id]);
                $steps = $stmtSteps->fetchAll();
                
                foreach ($steps as $st) {
                    $stmtInsertStep = $pdo->prepare("INSERT INTO citizen_steps (citizen_event_id, step_id, status) VALUES (?, ?, 'pending')");
                    $stmtInsertStep->execute([$citizen_event_id, $st['id']]);
                }
                
                // Create System Notification
                $notif_title = "Njoftim Proaktiv: " . $title;
                $notif_message = "I/E nderuar $full_name,\n\nSistemi e-Kosova ka detektuar një ngjarje të rëndësishme në jetën tuaj: \"$title\".\n\nKemi përgatitur një udhëzues hap pas hapi për ju. Ju lutemi kyçuni në dashboard për të parë çfarë duhet të bëni.";
                
                $stmtNot = $pdo->prepare("
                    INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status, sent_at)
                    VALUES (?, ?, ?, ?, 'system', 'sent', NOW())
                ");
                $stmtNot->execute([$user_id, $citizen_event_id, $notif_title, $notif_message]);
                $notifications_count++;
                
                // Create SMS Notification (Simulated log)
                $sms_message = "e-Kosova Proaktive: Detektuar ngjarja \"$title\". Hapat tuaj administrativë janë gati në portal.";
                $stmtSms = $pdo->prepare("
                    INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status, sent_at)
                    VALUES (?, ?, 'SMS Alert', ?, 'sms', 'sent', NOW())
                ");
                $stmtSms->execute([$user_id, $citizen_event_id, $sms_message]);
                $notifications_count++;
                
                // Create Email Notification (Simulated & logged, with mail support)
                $email_title = "e-Kosova Proaktive: " . $title;
                $stmtEmail = $pdo->prepare("
                    INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status, sent_at)
                    VALUES (?, ?, ?, ?, 'email', 'sent', NOW())
                ");
                $stmtEmail->execute([$user_id, $citizen_event_id, $email_title, $notif_message]);
                $notifications_count++;
                
                // Send actual HTML email if mail setup is available
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $headers .= "From: proactive@rks-gov.net" . "\r\n";
                
                $htmlMessage = "
                <html>
                <head>
                  <title>" . htmlspecialchars($email_title) . "</title>
                </head>
                <body style='font-family: Arial, sans-serif; color: #1e293b; background-color: #f8fafc; padding: 20px;'>
                  <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);'>
                    <div style='background: #0B2545; color: #ffffff; padding: 20px; border-bottom: 4px solid #FFC72C;'>
                      <h2 style='margin: 0; font-size: 20px;'>Qeveria e Kosovës - Portal Proaktiv</h2>
                    </div>
                    <div style='padding: 24px; line-height: 1.6;'>
                      <h3 style='color: #0B2545; margin-top: 0;'>" . htmlspecialchars($title) . "</h3>
                      <p>I/E nderuar " . htmlspecialchars($full_name) . ",</p>
                      <p style='white-space: pre-line;'>" . htmlspecialchars($notif_message) . "</p>
                      <hr style='border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;'>
                      <p style='font-size: 11px; color: #64748b;'>Kjo është një adresë e automatizuar shtetërore. Ju lutemi mos u përgjigjni drejtpërdrejt në këtë email.</p>
                    </div>
                  </div>
                </body>
                </html>";
                
                sendEmail($email, $email_title, $htmlMessage);
                
            }
        }
    }

    // -------------------------------------------------------------
    // DOCUMENT EXPIRATION SCANNER
    // -------------------------------------------------------------
    $output[] = "<div class='text-indigo-400 font-bold mt-4'><i class='fa-solid fa-file-shield mr-1'></i> Skanimi i Letërnjoftimeve, Pasaportave dhe Obligimeve të tjera...</div>";
    
    $stmtDocs = $pdo->query("
        SELECT ud.*, u.full_name, u.email, u.phone 
        FROM user_documents ud
        JOIN users u ON ud.user_id = u.id
        WHERE ud.status = 'active'
    ");
    $active_docs = $stmtDocs->fetchAll();
    
    $doc_alerts_count = 0;
    
    foreach ($active_docs as $doc) {
        $expiry_time = strtotime($doc['expiry_date']);
        $today_time = strtotime(date('Y-m-d'));
        $days_diff = intval(round(($expiry_time - $today_time) / 86400));
        
        if ($days_diff > 15 && $days_diff <= 30) {
            $alert_level = 'green';
            $theme_color = '#10B981';
            $level_name = 'Kujdes Fillestar (Nuk ka rrezik)';
            $risk_desc = "dokumenti skadon pas $days_diff ditësh (nën 30 ditë). Ju lutemi planifikoni rinovimin në ditët në vazhdim.";
        } elseif ($days_diff > 7 && $days_diff <= 15) {
            $alert_level = 'yellow';
            $theme_color = '#F59E0B';
            $level_name = 'Kujdes i Mesëm (Në rrezik të lehtë)';
            $risk_desc = "dokumenti skadon pas $days_diff ditësh (nën 15 ditë). Rekomandohet të filloni procedurat e aplikimit.";
        } elseif ($days_diff > 1 && $days_diff <= 7) {
            $alert_level = 'red';
            $theme_color = '#EF4444';
            $level_name = 'RREZIK SKADIMI (Në rrezik)';
            $risk_desc = "dokumenti skadon pas vetëm $days_diff ditësh! Ju lutemi veproni urgjentisht.";
        } elseif ($days_diff >= 0 && $days_diff <= 1) {
            $alert_level = 'red_flash';
            $theme_color = '#EF4444';
            $level_name = 'RREZIK KRITIK (Skadon nesër!)';
            $risk_desc = "dokumenti do të skadojë së shpejti (nesër ose sot)! Ju lutemi rinovoni menjëherë për të shmangur penalitetet.";
        }
        
        if ($alert_level !== null) {
            $title = "Paralajmërim Skadimi: " . $doc['document_name'];
            $msg = "I/E nderuar " . $doc['full_name'] . ",\n\nDokumenti juaj \"" . $doc['document_name'] . "\" (" . $doc['document_number'] . ") është afër skadimit: " . $risk_desc . " Vlefshmëria përfundon më: " . formatDateAl($doc['expiry_date']) . ". (" . $level_name . ")";
            
            // Check if already logged in DB
            $checkStmt = $pdo->prepare("SELECT id FROM notifications WHERE user_id = ? AND title = ? AND message LIKE ?");
            $checkStmt->execute([$doc['user_id'], $title, "%$alert_level%"]);
            
            if (!$checkStmt->fetch()) {
                // Insert System Notif
                $stmtNot = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, channel, status, sent_at)
                    VALUES (?, ?, ?, 'system', 'sent', NOW())
                ");
                $stmtNot->execute([$doc['user_id'], $title, $msg . " [$alert_level]"]);
                $notifications_count++;
                
                // Insert SMS log
                $sms_msg = "e-Kosova: " . $doc['document_name'] . " juaj skadon pas " . $days_diff . " ditësh! Ju lutemi veproni.";
                $stmtSms = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, channel, status, sent_at)
                    VALUES (?, 'SMS Alert', ?, 'sms', 'sent', NOW())
                ");
                $stmtSms->execute([$doc['user_id'], $sms_msg]);
                $notifications_count++;
                
                // Insert Email log
                $stmtEmail = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, channel, status, sent_at)
                    VALUES (?, ?, ?, 'email', 'sent', NOW())
                ");
                $stmtEmail->execute([$doc['user_id'], $title, $msg]);
                $notifications_count++;
            }
            
            // ALWAYS send actual HTML email on simulation click for immediate developer verification
            $htmlMessage = "
            <html>
            <body style='font-family: Arial, sans-serif; color: #1e293b; background-color: #f8fafc; padding: 20px;'>
              <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);'>
                <div style='background: #0B2545; color: #ffffff; padding: 20px; border-bottom: 4px solid " . $theme_color . ";'>
                  <h2 style='margin: 0; font-size: 20px;'>Qeveria e Kosovës - Njoftim Proaktiv</h2>
                </div>
                <div style='padding: 24px; line-height: 1.6;'>
                  <h3 style='color: " . $theme_color . "; margin-top: 0;'>" . htmlspecialchars($title) . "</h3>
                  <p>I/E nderuar " . htmlspecialchars($doc['full_name']) . ",</p>
                  <p style='background-color: " . $theme_color . "15; color: #1e293b; padding: 15px; border-left: 5px solid " . $theme_color . "; border-radius: 4px; font-weight: bold; white-space: pre-line;'>" . htmlspecialchars($msg) . "</p>
                  <p>Mund të aplikoni për rinovim drejtpërdrejt përmes portalit shtetëror e-Kosova ose duke u paraqitur në zyrat përkatëse komunale.</p>
                  <hr style='border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;'>
                  <p style='font-size: 11px; color: #64748b;'>Kjo është një adresë e automatizuar shtetërore. Ju lutemi mos u përgjigjni drejtpërdrejt në këtë email.</p>
                </div>
              </div>
            </body>
            </html>";
            
            sendEmail($doc['email'], $title, $htmlMessage);
            
            $output[] = "<div class='text-emerald-400 pl-8 text-[11px] font-bold'><i class='fa-solid fa-envelope-open-text mr-1'></i> Sent " . strtoupper($alert_level) . " email alert to " . $doc['email'] . " (" . $doc['document_name'] . " skadon pas " . $days_diff . " ditësh)</div>";
            $doc_alerts_count++;
        }
    }
    
    if ($doc_alerts_count === 0) {
        $output[] = "<div class='text-slate-500 pl-4 text-[11px]'><i class='fa-solid fa-circle-minus mr-1'></i> Nuk u detektua asnjë skadim i ri që kërkon alarm për sot.</div>";
    } else {
        $output[] = "<div class='text-emerald-400 pl-4 text-xs font-semibold'><i class='fa-solid fa-check-double mr-1'></i> U dërguan $doc_alerts_count alarme skadimi.</div>";
    }
    
    $timestamp_end = date('H:i:s');
    $output[] = "<div class='text-emerald-400 font-bold border-t border-slate-700 pt-2 mt-4'><span class='text-slate-500'>[$timestamp_end]</span> Skanimi përfundoi me sukses!</div>";
    $output[] = "<div class='text-slate-300 font-sans text-xs'>Raste të reja të trigeruara: <strong class='text-rksGold font-sans'>$triggered_count</strong> | Komunikime të dërguara: <strong class='text-rksGold font-sans'>$notifications_count</strong></div>";
    
} catch (PDOException $e) {
    $output[] = "<div class='text-red-500 font-bold mt-2'>[GABIM] Skanimi dështoi: " . $e->getMessage() . "</div>";
}

// Return output elements joined by newline
echo implode("\n", $output);
?>
