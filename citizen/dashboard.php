<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once '../config/db.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch User Profile
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($user && intval($user['is_first_login']) === 1) {
    header("Location: ../change-password.php");
    exit;
}

// -------------------------------------------------------------
// DYNAMIC MOCK SEEDING FOR TEST ACCOUNTS
// -------------------------------------------------------------
// 1. If Valbona Rexhepi is logged in, make sure Arian Rexhepi (newborn) exists
if ($user['personal_number'] === '1234567893') {
    $stmtNewborn = $pdo->prepare("SELECT id FROM users WHERE parent_id = ? AND birth_date > DATE_SUB(NOW(), INTERVAL 2 YEAR)");
    $stmtNewborn->execute([$user_id]);
    if (!$stmtNewborn->fetch()) {
        $newborn_birth = date('Y-m-d', strtotime('-2 months'));
        try {
            $stmtInsNewborn = $pdo->prepare("
                INSERT INTO users (parent_id, personal_number, email, password, is_first_login, full_name, phone, municipality, birth_date, gender, role)
                VALUES (?, '1234567895', 'arian.rexhepi@gmail.com', '1234567895', 0, 'Arian Rexhepi', '+38345000000', 'Prishtinë', ?, 'M', 'citizen')
            ");
            $stmtInsNewborn->execute([$user_id, $newborn_birth]);
        } catch (PDOException $e) {
            // Ignore if exists
        }
    }
}

// 2. Insert standard proactive events if not exists
try {
    $pdo->exec("
        INSERT INTO `life_events` (`id`, `title`, `description`, `category`, `trigger_type`, `trigger_value`, `status`) VALUES
        (5, 'Lindja e Fëmijës (Shtesat e Fëmijëve)', 'Sistemi ka regjistruar lindjen e fëmijës tuaj. Ju sugjerojmë të aplikoni menjëherë për shtesat e fëmijëve shtetërore.', 'citizen', 'date_match', 0, 'active'),
        (6, 'Diplomimi (Udhëzuesi i Karrierës dhe Taksave)', 'Urime diplomimin! Këtu do të gjeni pozita të hapura pune dhe udhëzuesin e taksave të Kosovës për punën e parë.', 'citizen', 'date_match', 0, 'active')
        ON DUPLICATE KEY UPDATE title=title;
    ");
    
    $pdo->exec("
        INSERT INTO `action_steps` (`id`, `event_id`, `step_order`, `title`, `description`, `responsible_institution`, `external_link`) VALUES
        (10, 5, 1, 'Aplikimi për shtesat e fëmijëve në e-Kosova', 'Aplikoni online përmes portalit duke ngarkuar certifikatën e lindjes së fëmijës.', 'Ministria e Financave, Punës dhe Transfereve', 'https://ekosova.rks-gov.net/Service/9'),
        (11, 5, 2, 'Verifikimi i xhirollogarisë së nënës', 'Sigurohuni që llogaria e shënuar në aplikim të jetë në emër të nënës për transferimin e shtesave.', 'Ministria e Financave, Punës dhe Transfereve', NULL),
        (12, 6, 1, 'Regjistrimi në platformën Superpuna', 'Subvencionim i pagës për punësimin e parë për të rinjtë e moshës 18-25 vjeç.', 'Ministria e Financave, Punës dhe Transfereve', 'https://superpuna.rks-gov.net/'),
        (13, 6, 2, 'Mësoni për Shkallët e Tatimit mbi Pagën', 'Tatimi në Kosovë: Pagat deri në 80€ (0%), nga 80€-250€ (4%), nga 250€-450€ (8%), mbi 450€ (10%). Zbritet 5% kontribut pensional.', 'Administrata Tatimore e Kosovës (ATK)', 'https://www.atk-ks.org/'),
        (14, 6, 3, 'Kërkimi i Pozitave të Përshtatshme të Punës', 'Kërkoni pozita të hapura pune në portalin zyrtar të APRK-së.', 'Agjencia e Punësimit (APRK)', 'https://aprk.rks-gov.net/')
        ON DUPLICATE KEY UPDATE title=title;
    ");
} catch (PDOException $e) {
    // Ignore
}

// -------------------------------------------------------------
// HANDLE TEST SIMULATION ENDPOINTS (INLINE)
// -------------------------------------------------------------
if (isset($_GET['simulate_event'])) {
    $sim = $_GET['simulate_event'];
    if ($sim === 'graduate') {
        try {
            $stmtC = $pdo->prepare("SELECT id FROM citizen_events WHERE user_id = ? AND event_id = 6");
            $stmtC->execute([$user_id]);
            if (!$stmtC->fetch()) {
                $stmtIns = $pdo->prepare("INSERT INTO citizen_events (user_id, event_id, status, scheduled_date, triggered_at) VALUES (?, 6, 'in_progress', NOW(), NOW())");
                $stmtIns->execute([$user_id]);
                $c_event_id = $pdo->lastInsertId();
                
                $stmtSteps = $pdo->prepare("SELECT id FROM action_steps WHERE event_id = 6");
                $stmtSteps->execute();
                $steps = $stmtSteps->fetchAll();
                
                $stmtInsStep = $pdo->prepare("INSERT INTO citizen_steps (citizen_event_id, step_id, status) VALUES (?, ?, 'pending')");
                foreach ($steps as $s) {
                    $stmtInsStep->execute([$c_event_id, $s['id']]);
                }
                
                $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status, sent_at) VALUES (?, ?, 'Urime Diplomimi!', 'Sistemi e-Kosova ka regjistruar diplomimin tuaj. Shikoni udhëzuesin e taksave dhe punësimit.', 'system', 'sent', NOW())");
                $stmtNotif->execute([$user_id, $c_event_id]);
            }
        } catch (PDOException $e) {}
        header("Location: dashboard.php");
        exit;
    } elseif ($sim === 'newborn') {
        try {
            $stmtC = $pdo->prepare("SELECT id FROM citizen_events WHERE user_id = ? AND event_id = 5");
            $stmtC->execute([$user_id]);
            if (!$stmtC->fetch()) {
                $stmtIns = $pdo->prepare("INSERT INTO citizen_events (user_id, event_id, status, scheduled_date, triggered_at) VALUES (?, 5, 'in_progress', NOW(), NOW())");
                $stmtIns->execute([$user_id]);
                $c_event_id = $pdo->lastInsertId();
                
                $stmtSteps = $pdo->prepare("SELECT id FROM action_steps WHERE event_id = 5");
                $stmtSteps->execute();
                $steps = $stmtSteps->fetchAll();
                
                $stmtInsStep = $pdo->prepare("INSERT INTO citizen_steps (citizen_event_id, step_id, status) VALUES (?, ?, 'pending')");
                foreach ($steps as $s) {
                    $stmtInsStep->execute([$c_event_id, $s['id']]);
                }
                
                $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status, sent_at) VALUES (?, ?, 'Aplikimi për Shtesat e Fëmijëve', 'Sistemi ka regjistruar lindjen e fëmijës tuaj. Ju lutem aplikoni për shtesat në e-Kosova.', 'system', 'sent', NOW())");
                $stmtNotif->execute([$user_id, $c_event_id]);
            }
        } catch (PDOException $e) {}
        header("Location: dashboard.php");
        exit;
    } elseif ($sim === 'reset_expirations') {
        // Resets document expiration offsets for testing alert colors
        try {
            $pdo->prepare("UPDATE user_documents SET expiry_date = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE document_type = 'leternjoftimi' AND user_id = ?")->execute([$user_id]);
            $pdo->prepare("UPDATE user_documents SET expiry_date = DATE_ADD(NOW(), INTERVAL 15 DAY) WHERE document_type = 'pasaporta' AND user_id = ?")->execute([$user_id]);
            $pdo->prepare("UPDATE user_documents SET expiry_date = DATE_ADD(NOW(), INTERVAL 7 DAY) WHERE document_type = 'leja_kerrit' AND user_id = ?")->execute([$user_id]);
            $pdo->prepare("UPDATE user_documents SET expiry_date = DATE_ADD(NOW(), INTERVAL 1 DAY) WHERE document_type = 'regjistrimi_kerrit' AND user_id = ?")->execute([$user_id]);
        } catch (PDOException $e) {}
        header("Location: dashboard.php");
        exit;
    }
}

include_once '../config/email.php';

// -------------------------------------------------------------
// AUTOMATIC EXPIRATION NOTIFICATION ENGINE
// -------------------------------------------------------------
try {
    $today_dt = new DateTime();
    
    // Fetch user details for seeding/age calculations
    $stmtUDetails = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmtUDetails->execute([$user_id]);
    $userRow = $stmtUDetails->fetch();

    // Auto Seed Documents if citizen has 0 documents in DB
    $stmtCountDocs = $pdo->prepare("SELECT COUNT(*) FROM user_documents WHERE user_id = ?");
    $stmtCountDocs->execute([$user_id]);
    if ($stmtCountDocs->fetchColumn() == 0 && $userRow) {
        $user_age = date_diff(date_create($userRow['birth_date']), date_create('now'))->y;
        
        $stmtInsertDoc = $pdo->prepare("
            INSERT INTO user_documents (user_id, document_type, document_name, document_number, expiry_date, status, additional_info)
            VALUES (?, ?, ?, ?, ?, 'Active', ?)
        ");
        
        // 1. Leternjoftimi: cdo 5 vjet
        $id_expiry = date('Y-m-d', strtotime('+' . rand(1, 4) . ' years +' . rand(1, 30) . ' days'));
        $stmtInsertDoc->execute([$user_id, 'leternjoftimi', 'Letërnjoftimi RKS', 'N' . rand(10000000, 99999999), $id_expiry, 'Republika e Kosovës (Vlefshmëria 5-Vjeçare)']);
        
        // 2. Pasaporta: ner 18 vjet -> 5 vjet, permbi 18 -> 10 vjet
        $pass_years = ($user_age < 18) ? 5 : 10;
        $pass_expiry = date('Y-m-d', strtotime('+' . rand(1, $pass_years - 1) . ' years +' . rand(1, 30) . ' days'));
        $stmtInsertDoc->execute([$user_id, 'pasaporta', 'Pasaporta Biometrike RKS', 'P' . rand(10000000, 99999999), $pass_expiry, "Biometrike (Vlefshmëria {$pass_years}-Vjeçare)"]);
        
        if ($user_age >= 18) {
            // 3. Leja e vozitjes: 10 vjet
            $license_expiry = date('Y-m-d', strtotime('+' . rand(1, 9) . ' years +' . rand(1, 30) . ' days'));
            $stmtInsertDoc->execute([$user_id, 'leja_kerrit', 'Leja e Vozitjes', 'L' . rand(10000000, 99999999), $license_expiry, 'Kategoria B (Vlefshmëria 10-Vjeçare)']);
            
            // 4. Regjistrimi i kerrit: 1 vit
            $reg_expiry = date('Y-m-d', strtotime('+' . rand(1, 11) . ' months'));
            $stmtInsertDoc->execute([$user_id, 'regjistrimi_kerrit', 'Regjistrimi i Automjetit', rand(10, 99) . '-' . rand(100, 999) . '-KS', $reg_expiry, 'Automjeti personal (Cikli 1-Vjeçar)']);
        }
    }

    $stmtMyDocs = $pdo->prepare("SELECT * FROM user_documents WHERE user_id = ? AND status = 'Active'");
    $stmtMyDocs->execute([$user_id]);
    $myDocs = $stmtMyDocs->fetchAll();

    // Fetch user full name & email
    $stmtUInfo = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ?");
    $stmtUInfo->execute([$user_id]);
    $uInfo = $stmtUInfo->fetch();

    foreach ($myDocs as $doc) {
        if (empty($doc['expiry_date'])) continue;
        
        $expiry_dt = new DateTime($doc['expiry_date']);
        $diff = $today_dt->diff($expiry_dt);
        $days_left = $diff->days;
        
        if ($expiry_dt < $today_dt) {
            $days_left = -$days_left;
        }
        
        $threshold = null;
        if ($days_left > 15 && $days_left <= 30) {
            $threshold = 30;
        } elseif ($days_left > 7 && $days_left <= 15) {
            $threshold = 15;
        } elseif ($days_left > 1 && $days_left <= 7) {
            $threshold = 7;
        } elseif ($days_left >= 0 && $days_left <= 1) {
            $threshold = 1;
        }
        
        if ($threshold !== null) {
            $unique_tag = "[auto_alert:{$doc['document_type']}:{$threshold}]";
            
            // Check if this alert has already been sent
            $stmtCheckAlert = $pdo->prepare("
                SELECT COUNT(*) 
                FROM notifications 
                WHERE user_id = ? AND message LIKE ?
            ");
            $stmtCheckAlert->execute([$user_id, "%" . $unique_tag . "%"]);
            $alertExists = $stmtCheckAlert->fetchColumn() > 0;
            
            if (!$alertExists) {
                $tag = '';
                $email_theme_color = '#1E3A8A';
                $email_border_left = '4px solid #64748b';
                $email_text_warning = "Afati i mbetur: {$threshold} ditë.";
                $email_title = "Njoftim Skadimi";
                $email_extra_css = '';
                $email_class = '';
                
                if ($threshold == 30) {
                    $tag = '[green]';
                    $email_theme_color = '#10B981'; // Green
                    $email_border_left = '4px solid #10B981';
                    $email_text_warning = "Kujdes: dokumenti skadon së shpejti pas 30 ditësh. Ju lutemi të filloni procedurat e përtëritjes.";
                    $email_title = "Njoftim Skadimi (30 Ditë - Gjelbër)";
                } elseif ($threshold == 15) {
                    $tag = '[yellow]';
                    $email_theme_color = '#F59E0B'; // Yellow
                    $email_border_left = '4px solid #F59E0B';
                    $email_text_warning = "Vëmendje: dokumenti është pak në rrezik skadimi (15 ditë). Veproni së shpejti.";
                    $email_title = "Njoftim Skadimi (15 Ditë - Verdhë)";
                } elseif ($threshold == 7) {
                    $tag = '[red]';
                    $email_theme_color = '#EF4444'; // Red
                    $email_border_left = '4px solid #EF4444';
                    $email_text_warning = "RREZIK: dokumenti skadon pas 7 ditëve! Veproni urgjentisht për të shmangur gjobat.";
                    $email_title = "Njoftim Skadimi (7 Ditë - Kuqe)";
                } elseif ($threshold == 1) {
                    $tag = '[red_flash]';
                    $email_theme_color = '#DC2626'; // Dark Red Flashing
                    $email_border_left = '4px solid #DC2626';
                    $email_text_warning = "RREZIK KRITIK: Dokumenti skadon nesër! Rinovoni menjëherë!";
                    $email_title = "RREZIK KRITIK: Skadon Nesër! (1 Ditë - Kuqe Flashing)";
                    $email_extra_css = "
                        <style>
                            @keyframes flashRed {
                                0% { background-color: #FEE2E2; border-color: #EF4444; box-shadow: 0 0 5px #EF4444; }
                                100% { background-color: #FCA5A5; border-color: #B91C1C; box-shadow: 0 0 15px #B91C1C; }
                            }
                            .flashing-box {
                                animation: flashRed 0.8s infinite alternate !important;
                                border: 2px solid #DC2626 !important;
                            }
                        </style>
                    ";
                    $email_class = 'flashing-box';
                }
                
                $notif_title = "Njoftim Automatik: Afati i Skadimit për {$doc['document_name']}";
                $notif_msg = "Dokumenti juaj '{$doc['document_name']}' me numër {$doc['document_number']} skadon pas saktësisht {$threshold} ditësh. Ju lutemi merrni masat e nevojshme. {$tag} {$unique_tag}";
                
                // 1. Insert into notifications
                $stmtInsertAlert = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, channel, status, sent_at)
                    VALUES (?, ?, ?, 'email', 'sent', NOW())
                ");
                $stmtInsertAlert->execute([$user_id, $notif_title, $notif_msg]);
                
                // 2. Send SMTP email
                if ($uInfo && !empty($uInfo['email'])) {
                    $email_subject = "e-Kosova - Paralajmërim për Skadim ({$threshold} Ditë)";
                    $email_body = "
                        <html>
                        <head>
                            {$email_extra_css}
                        </head>
                        <body style='font-family: Arial, sans-serif; background-color: #f1f5f9; padding: 20px;'>
                            <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background-color: #ffffff; box-shadow: 0 4px 6px rgba(0,0,0,0.05);'>
                                <div style='text-align: center; border-bottom: 3px solid {$email_theme_color}; padding-bottom: 15px; margin-bottom: 20px;'>
                                    <h2 style='color: #1E3A8A; margin: 0;'>REPUBLIKA E KOSOVËS</h2>
                                    <p style='color: {$email_theme_color}; font-weight: bold; margin: 5px 0 0; text-transform: uppercase; letter-spacing: 1px;'>{$email_title}</p>
                                </div>
                                
                                <p>I/E nderuar <strong>" . htmlspecialchars($uInfo['full_name']) . "</strong>,</p>
                                
                                <p>Ky është njoftim automatik proaktiv i sistemit për dokumentin tuaj:</p>
                                
                                <div class='{$email_class}' style='background-color: #f8fafc; padding: 15px; border-radius: 8px; border-left: {$email_border_left}; margin: 20px 0;'>
                                    <p style='margin: 5px 0;'><strong>Dokumenti:</strong> {$doc['document_name']}</p>
                                    <p style='margin: 5px 0;'><strong>Numri:</strong> {$doc['document_number']}</p>
                                    <p style='margin: 5px 0;'><strong>Data e Skadimit:</strong> " . date('d.m.Y', strtotime($doc['expiry_date'])) . "</p>
                                    <p style='margin: 5px 0; color: {$email_theme_color}; font-weight: bold;'>Afati i mbetur: {$threshold} ditë!</p>
                                </div>
                                
                                <div style='background-color: #eff6ff; padding: 15px; border-radius: 8px; border: 1px solid #bfdbfe; font-size: 13px; color: #1e3a8a; margin: 20px 0; line-height: 1.5;'>
                                    <strong>Udhëzim:</strong> {$email_text_warning} Ju lutemi kyçuni në llogarinë tuaj në portalin proaktiv e-Kosova për të nisur procedurat e rinovimit direkt online.
                                </div>
                                
                                <p style='font-size: 13px; color: #475569;'>Për të shkuar në panelin tuaj të shërbimeve, klikoni më poshtë:</p>
                                <div style='text-align: center; margin: 20px 0;'>
                                    <a href='http://localhost/junction4/' target='_blank' style='background-color: #1E3A8A; color: #ffffff; padding: 12px 30px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 14px; display: inline-block;'>Hap e-Kosova Proaktive</a>
                                </div>
                                
                                <hr style='border: 0; border-top: 1px solid #e2e8f0; margin: 25px 0;' />
                                
                                <p style='font-size: 10px; color: #94a3b8; text-align: center; margin: 0;'>
                                    Ky është një email i gjeneruar automatikisht nga platforma e-Kosova Proaktive.<br />
                                    Agjencia e Shoqërisë së Informacionit (ASHI) &copy; " . date('Y') . "
                                </p>
                            </div>
                        </body>
                        </html>
                    ";
                    sendEmail($uInfo['email'], $email_subject, $email_body);
                }
            }
        }
    }
} catch (Exception $e) {}

include_once '../includes/header.php';

// Fetch 3 most recent notifications for the top section
$stmtNotif = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY sent_at DESC LIMIT 3");
$stmtNotif->execute([$user_id]);
$recent_notifications = $stmtNotif->fetchAll();

// Fetch Active Citizen Events (Checklists)
$stmtEvents = $pdo->prepare("
    SELECT ce.id as citizen_event_id, ce.status, ce.scheduled_date, ce.triggered_at,
           le.id as event_id, le.title, le.description, le.category
    FROM citizen_events ce
    JOIN life_events le ON ce.event_id = le.id
    WHERE ce.user_id = ? AND ce.status != 'completed'
    ORDER BY ce.triggered_at DESC
");
$stmtEvents->execute([$user_id]);
$active_events = $stmtEvents->fetchAll();

// Fetch all documents for this citizen from user_documents
$stmtDocs = $pdo->prepare("SELECT * FROM user_documents WHERE user_id = ?");
$stmtDocs->execute([$user_id]);
$db_docs = [];
while ($row = $stmtDocs->fetch()) {
    $db_docs[$row['document_type']] = $row;
}

// Calculate citizen's age
$user_age = date_diff(date_create($user['birth_date']), date_create('now'))->y;

// Check if user is a business owner (based on user field business_name)
$is_business_owner = !empty($user['business_name']);

// Query children under 18
$stmtChildren = $pdo->prepare("SELECT * FROM users WHERE parent_id = ? AND birth_date > DATE_SUB(NOW(), INTERVAL 18 YEAR)");
$stmtChildren->execute([$user_id]);
$children_u18 = $stmtChildren->fetchAll();

// Fetch child vaccination records
$child_vaccines_map = [];
if (!empty($children_u18)) {
    $child_ids = array_column($children_u18, 'id');
    $placeholders = implode(',', array_fill(0, count($child_ids), '?'));
    $stmtCV = $pdo->prepare("SELECT * FROM user_documents WHERE user_id IN ($placeholders) AND document_type = 'vaksinim_femijes'");
    $stmtCV->execute($child_ids);
    while ($cv = $stmtCV->fetch()) {
        $child_vaccines_map[$cv['user_id']][] = $cv;
    }
}

// Predefine standard document tiles configuration
$tiles_config = [
    'leternjoftimi' => [
        'name' => 'Letërnjoftimi',
        'icon' => 'fa-id-card',
        'bg' => 'from-blue-600 to-indigo-700',
        'info' => 'Letërnjoftimi i Republikës së Kosovës. Pagesa e taksës është 10 EUR përmes e-Kosova ose bankës. Afati i rinovimit zgjat 7-10 ditë pune.',
        'link' => 'https://ekosova.rks-gov.net/Service/1',
        'link_text' => 'Apliko për Rinovim'
    ],
    'pasaporta' => [
        'name' => 'Pasaporta',
        'icon' => 'fa-passport',
        'bg' => 'from-emerald-600 to-teal-700',
        'info' => 'Pasaporta biometrike RKS. Pagesa për aplikim standard është 30 EUR (për të rritur). Aplikimi kryhet personalisht pranë ARC.',
        'link' => 'https://ekosova.rks-gov.net/Service/2',
        'link_text' => 'Rinovo Pasaportën'
    ],
    'leja_kerrit' => [
        'name' => 'Leja e Vozitjes',
        'icon' => 'fa-id-badge',
        'bg' => 'from-purple-600 to-fuchsia-700',
        'info' => 'Patentë Shoferi i Kosovës. Kërkohet kryerja e vizitës mjekësore paraprake dhe pagesa e taksës prej 15 EUR.',
        'link' => 'https://ekosova.rks-gov.net/Service/3',
        'link_text' => 'Rinovo Patentë Shoferin'
    ],
    'regjistrimi_kerrit' => [
        'name' => 'Regjistrimi i Automjetit',
        'icon' => 'fa-car',
        'bg' => 'from-amber-600 to-orange-700',
        'info' => 'Sigurimi i automjetit, taksa rrugore komunale, dhe kontrolli teknik janë hapat paraprakë për regjistrimin e rregullt vjetor.',
        'link' => 'https://ekosova.rks-gov.net/Service/4',
        'link_text' => 'Regjistro Automjetin'
    ],
    'tatim_prone' => [
        'name' => 'Tatimi në Pronë',
        'icon' => 'fa-building-columns',
        'bg' => 'from-cyan-600 to-blue-700',
        'info' => 'Paguani këstin e parë të tatimit në pronë deri më 30 Prill dhe këstin e dytë deri më 30 Shtator për të shmangur ndëshkimet.',
        'link' => 'https://tatimiinprone-rks.org/',
        'link_text' => 'Paguaj Tatimin Online'
    ],
    'viza_schengen' => [
        'name' => 'Viza Schengen',
        'icon' => 'fa-globe',
        'bg' => 'from-rose-600 to-pink-700',
        'info' => 'Qëndrim i lirë për qëllime turistike dhe familjare deri në 90 ditë brenda 180 ditëve në zonën e marrëveshjes Schengen.',
        'link' => 'https://ambasadat.rks-gov.net/',
        'link_text' => 'Kushtet e Udhëtimit'
    ],
    'kartela_bankare' => [
        'name' => 'Kartela Bankare',
        'icon' => 'fa-credit-card',
        'bg' => 'from-slate-700 to-slate-900',
        'info' => 'Kartela e kreditit / debitit NLB Visa ose kartela të tjera aktive. Rinovohet automatikisht nga banka para muajit të skadimit.',
        'link' => 'https://nlb-kos.com/',
        'link_text' => 'Vizito NLB Portal'
    ],
    'kontrata_sherbimit' => [
        'name' => 'Kontrata e Shërbimit',
        'icon' => 'fa-file-signature',
        'bg' => 'from-yellow-600 to-amber-700',
        'info' => 'Kontrata për internet dhe televizion kabllor me operatorin IPKO ose Kujtesa. Skadimi i kontratës mundëson ndryshimin e pakos.',
        'link' => 'https://ipko.com/',
        'link_text' => 'Vizito IPKO'
    ],
    'vaksinim_kafshve' => [
        'name' => 'Vaksinimi i Kafshëve',
        'icon' => 'fa-paw',
        'bg' => 'from-emerald-700 to-green-900',
        'info' => 'Vaksinimi vjetor i detyrueshëm i qenve dhe maceve kundër tërbimit, regjistruar në regjistrin kombëtar të AUV-it.',
        'link' => 'https://auv.rks-gov.net/',
        'link_text' => 'Agjencia e Ushqimit AUV'
    ],
    'vaksinim_femijes' => [
        'name' => 'Vaksinimi i Fëmijës',
        'icon' => 'fa-baby',
        'bg' => 'from-rose-600 to-pink-700',
        'info' => 'Vaksinimi i detyrueshëm sipas kalendarit kombëtar të vaksinimit (HepB, DTP, MMR, Polio). Regjistrohet në databazën e QKMF.',
        'link' => '#',
        'link_text' => 'Regjistro Vaksinën'
    ]
];

// Append business tiles if owner
if ($is_business_owner) {
    $tiles_config['atk_taxes'] = [
        'name' => 'Tatimi ATK',
        'icon' => 'fa-calculator',
        'bg' => 'from-red-700 to-red-900',
        'info' => 'Deklarimi i rregullt tremujor i tatimeve dhe kontributeve pensionale për biznesin tuaj në portalin zyrtar EDI të ATK-së.',
        'link' => 'https://edi.atk-ks.org/',
        'link_text' => 'Deklaro në EDI'
    ];
    $tiles_config['certifikata_fiskale'] = [
        'name' => 'Çertifikata Fiskale',
        'icon' => 'fa-certificate',
        'bg' => 'from-sky-700 to-sky-950',
        'info' => 'Çertifikata digjitale e pajisjes fiskale për transmetimin e faturave të fiskalizuara në kohë reale.',
        'link' => 'https://www.atk-ks.org/',
        'link_text' => 'Statusi i Fiskalizimit'
    ];
    $tiles_config['libreza_sanitare'] = [
        'name' => 'Libreza Sanitare',
        'icon' => 'fa-file-medical',
        'bg' => 'from-teal-600 to-teal-900',
        'info' => 'Kontrolli i rregullt shëndetësor i punonjësve në sektorin e gastronomisë dhe ushqimit, i vlefshëm për 6 muaj.',
        'link' => 'https://auv.rks-gov.net/',
        'link_text' => 'Kërko Kontroll'
    ];
    $tiles_config['kontrata_qirase'] = [
        'name' => 'Kontrata e Qirasë',
        'icon' => 'fa-key',
        'bg' => 'from-stone-700 to-stone-900',
        'info' => 'Kontrata e qirasë së lokalit komercial të biznesit, e regjistruar për obligime tatimore mbi qiratë (10%).',
        'link' => 'https://www.atk-ks.org/',
        'link_text' => 'Deklaro Qirasë'
    ];
}
?>

<!-- Container for active emergency alerts check (updated via polling) -->
<div id="emergencyAlertContainer" class="space-y-4 mb-6 hidden"></div>

<!-- Citizen Dashboard Container -->
<div class="space-y-8">

    <!-- Welcoming Banner -->
    <div class="bg-gradient-to-r from-rksBlue to-indigo-900 rounded-3xl p-6 md:p-8 text-white shadow-xl relative overflow-hidden border-b-4 border-rksGold">
        <div class="relative z-10 space-y-3">
            <div class="flex items-center gap-3">
                <span class="bg-rksGold text-rksBlue font-black text-[10px] uppercase tracking-widest px-3 py-1 rounded-full">Qytetar</span>
                <span class="bg-white/10 px-3 py-1 rounded-full text-xs font-semibold">Komuna: <?php echo htmlspecialchars($user['municipality']); ?></span>
            </div>
            <h2 class="text-3xl md:text-5xl font-black tracking-tight" id="welcomeText">
                Mirëseerdhët, <?php echo htmlspecialchars($user['full_name']); ?>!
            </h2>
            <p class="text-sm md:text-base text-slate-200 max-w-2xl font-medium leading-relaxed">
                Platforma proaktive shtetërore e Kosovës parashikon nevojat tuaja, ju njofton me kohë dhe ju udhëheq hap pas hapi në çdo dokument dhe ngjarje jetësore.
            </p>
            <div class="pt-2 flex flex-wrap gap-2 text-xs">
                <span class="bg-white/10 px-3.5 py-1.5 rounded-xl border border-white/20">
                    <strong class="text-rksGold">Numri Personal:</strong> <?php echo htmlspecialchars($user['personal_number']); ?>
                </span>
                <span class="bg-white/10 px-3.5 py-1.5 rounded-xl border border-white/20">
                    <strong class="text-rksGold">Data e Lindjes:</strong> <?php echo formatDateAl($user['birth_date']); ?>
                </span>
                <?php if ($is_business_owner): ?>
                    <span class="bg-emerald-500/20 px-3.5 py-1.5 rounded-xl border border-emerald-500/30 text-emerald-300 font-bold">
                        <i class="fa-solid fa-briefcase text-rksGold mr-1"></i> Biznesi: <?php echo htmlspecialchars($user['business_name']); ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <i class="fa-solid fa-shield-halved text-white/5 text-[200px] absolute -right-10 -bottom-10 pointer-events-none"></i>
    </div>

    <!-- 1. Top Section: 3 Most Recent Notifications -->
    <div class="space-y-3">
        <h3 class="font-extrabold text-rksBlue text-lg flex items-center gap-2">
            <i class="fa-solid fa-bell text-rksGold"></i>
            <span>Tre Njoftimet e Fundit</span>
        </h3>
        
        <?php if (empty($recent_notifications)): ?>
            <div class="bg-white rounded-2xl border border-slate-100 p-6 text-center text-slate-400 italic text-xs">
                Nuk keni ndonjë njoftim të regjistruar kohët e fundit.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($recent_notifications as $rn): 
                    $rn_icon = 'fa-bell';
                    $rn_bg = 'bg-slate-50 border-slate-200';
                    $rn_text = 'text-slate-800';
                    $rn_style = '';
                    $days_left_badge = '';
                    
                    if (strpos($rn['message'], '[red_flash]') !== false || strpos($rn['title'], 'ALARM') !== false || strpos($rn['title'], 'RREZIK') !== false) {
                        $rn_icon = 'fa-triangle-exclamation animate-pulse';
                        $rn_bg = 'bg-red-50 border-red-200';
                        $rn_text = 'text-red-950';
                        $rn_style = 'box-shadow: 0 0 15px rgba(239, 68, 68, 0.6); border: 2px solid #EF4444;';
                        $days_left_badge = '<span class="px-2 py-0.5 rounded-full bg-red-600 text-white font-black animate-pulse text-[8px]">Edhe 1 ditë!</span>';
                    } elseif (strpos($rn['message'], '[red]') !== false) {
                        $rn_icon = 'fa-circle-exclamation';
                        $rn_bg = 'bg-red-50/50 border-red-100';
                        $rn_text = 'text-red-900';
                        $rn_style = 'box-shadow: 0 0 12px rgba(239, 68, 68, 0.4); border: 1.5px solid #EF4444;';
                        $days_left_badge = '<span class="px-2 py-0.5 rounded-full bg-red-500 text-white font-extrabold text-[8px]">Edhe 7 ditë</span>';
                    } elseif (strpos($rn['message'], '[yellow]') !== false) {
                        $rn_icon = 'fa-triangle-exclamation';
                        $rn_bg = 'bg-amber-50 border-amber-200';
                        $rn_text = 'text-amber-900';
                        $rn_style = 'box-shadow: 0 0 12px rgba(245, 158, 11, 0.4); border: 1.5px solid #F59E0B;';
                        $days_left_badge = '<span class="px-2 py-0.5 rounded-full bg-amber-500 text-white font-extrabold text-[8px]">Edhe 15 ditë</span>';
                    } elseif (strpos($rn['message'], '[green]') !== false) {
                        $rn_icon = 'fa-circle-info';
                        $rn_bg = 'bg-emerald-50 border-emerald-200';
                        $rn_text = 'text-emerald-900';
                        $rn_style = 'box-shadow: 0 0 12px rgba(16, 185, 129, 0.4); border: 1.5px solid #10B981;';
                        $days_left_badge = '<span class="px-2 py-0.5 rounded-full bg-emerald-500 text-white font-extrabold text-[8px]">Edhe 30 ditë</span>';
                    }
                    
                    // Regex fallback if tags are not present
                    if (empty($days_left_badge)) {
                        if (preg_match('/skadon pas (vetëm )?30 dit/ui', $rn['message'])) {
                            $days_left_badge = '<span class="px-2 py-0.5 rounded-full bg-emerald-500 text-white font-extrabold text-[8px]">Edhe 30 ditë</span>';
                            $rn_style = 'box-shadow: 0 0 12px rgba(16, 185, 129, 0.4); border: 1.5px solid #10B981;';
                        } elseif (preg_match('/skadon pas (vetëm )?15 dit/ui', $rn['message'])) {
                            $days_left_badge = '<span class="px-2 py-0.5 rounded-full bg-amber-500 text-white font-extrabold text-[8px]">Edhe 15 ditë</span>';
                            $rn_style = 'box-shadow: 0 0 12px rgba(245, 158, 11, 0.4); border: 1.5px solid #F59E0B;';
                        } elseif (preg_match('/skadon pas (vetëm )?7 dit/ui', $rn['message'])) {
                            $days_left_badge = '<span class="px-2 py-0.5 rounded-full bg-red-500 text-white font-extrabold text-[8px]">Edhe 7 ditë</span>';
                            $rn_style = 'box-shadow: 0 0 12px rgba(239, 68, 68, 0.4); border: 1.5px solid #EF4444;';
                        } elseif (preg_match('/skadojë NESËR/ui', $rn['message']) || preg_match('/1 dit/ui', $rn['message'])) {
                            $days_left_badge = '<span class="px-2 py-0.5 rounded-full bg-red-600 text-white font-black animate-pulse text-[8px]">Edhe 1 ditë!</span>';
                            $rn_style = 'box-shadow: 0 0 15px rgba(239, 68, 68, 0.6); border: 2px solid #EF4444;';
                        }
                    }
                ?>
                    <div class="p-4 rounded-2xl border <?php echo $rn_bg; ?> flex items-start gap-3 hover-lift transition" style="<?php echo $rn_style; ?>">
                        <div class="p-2 rounded-xl bg-white shadow-sm <?php echo (strpos($rn_bg, 'red') !== false) ? 'text-red-600' : ((strpos($rn_bg, 'amber') !== false) ? 'text-amber-500' : 'text-slate-500'); ?>">
                            <i class="fa-solid <?php echo $rn_icon; ?> text-sm"></i>
                        </div>
                        <div class="space-y-1 flex-grow overflow-hidden">
                            <div class="flex justify-between items-start gap-1">
                                <h5 class="font-extrabold text-xs truncate <?php echo $rn_text; ?>"><?php echo htmlspecialchars($rn['title']); ?></h5>
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <span class="text-[9px] text-slate-400 font-sans whitespace-nowrap"><?php echo date('d.m / H:i', strtotime($rn['sent_at'])); ?></span>
                                    <?php echo $days_left_badge; ?>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed">
                                <?php
                                $clean_msg = preg_replace('/\[auto_alert:[^\]]+\]/', '', $rn['message']);
                                $clean_msg = str_replace(['[green]', '[yellow]', '[red]', '[red_flash]'], '', $clean_msg);
                                echo htmlspecialchars(trim($clean_msg));
                                ?>
                            </p>
                            <button class="btn-tts text-rksBlue hover:underline text-[9px] font-bold flex items-center gap-0.5 pt-0.5" data-text="<?php echo htmlspecialchars($rn['title'] . ". " . $clean_msg); ?>">
                                <i class="fa-solid fa-ear-listen text-rksGold"></i> Dëgjo
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 2. AI Suggestions / Recommendations (Newborn and Graduate) -->
    <!-- Newborn Allowance Banner -->
    <?php 
    $stmtBabies = $pdo->prepare("SELECT * FROM users WHERE parent_id = ? AND birth_date > DATE_SUB(NOW(), INTERVAL 2 YEAR)");
    $stmtBabies->execute([$user_id]);
    $babies = $stmtBabies->fetchAll();
    ?>
    <?php if (!empty($babies) && $user['gender'] === 'F'): ?>
        <?php foreach ($babies as $baby): ?>
            <div class="bg-gradient-to-r from-pink-500 to-rose-600 rounded-3xl p-6 text-white shadow-lg relative overflow-hidden border-b-4 border-rose-300">
                <div class="relative z-10 flex flex-col md:flex-row justify-between items-center gap-6">
                    <div class="space-y-2 flex-grow">
                        <span class="bg-white/20 text-white font-black text-[9px] uppercase tracking-widest px-3 py-1 rounded-full">
                            <i class="fa-solid fa-robot mr-1"></i> Sugjerim Inteligjent nga AI
                        </span>
                        <h4 class="font-black text-xl">Shtesat Shtetërore e Fëmijëve për <?php echo htmlspecialchars($baby['full_name']); ?></h4>
                        <p class="text-xs text-rose-100 max-w-3xl leading-relaxed">
                            Sistemi ynë ka detektuar regjistrimin e fëmijës tuaj të porsalindur. Sipas ligjeve në fuqi, ju keni të drejtë të aplikoni dhe të përfitoni shtesat financiare mujore prej 20 EUR. Aplikoni menjëherë online për të shmangur vonesat.
                        </p>
                    </div>
                    <a href="https://ekosova.rks-gov.net/Service/9" target="_blank" class="bg-white hover:bg-rose-50 text-rose-600 font-extrabold py-3 px-6 rounded-2xl text-xs transition shadow-sm whitespace-nowrap">
                        Apliko Tani në e-Kosova
                    </a>
                </div>
                <i class="fa-solid fa-baby-carriage text-white/5 text-[150px] absolute right-5 -bottom-10 pointer-events-none"></i>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Graduation Guidance Banner -->
    <?php 
    $stmtGrad = $pdo->prepare("SELECT id FROM citizen_events WHERE user_id = ? AND event_id = 6 AND status != 'completed'");
    $stmtGrad->execute([$user_id]);
    $hasGradEvent = $stmtGrad->fetch();
    ?>
    <?php if ($hasGradEvent): ?>
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-3xl p-6 text-white shadow-lg relative overflow-hidden border-b-4 border-indigo-400">
            <div class="relative z-10 space-y-4">
                <div class="space-y-1">
                    <span class="bg-white/20 text-white font-black text-[9px] uppercase tracking-widest px-3 py-1 rounded-full">
                        <i class="fa-solid fa-robot mr-1"></i> Udhëzuesi i Karrierës dhe Taksave (AI)
                    </span>
                    <h4 class="font-black text-xl">Urime për Diplomimin! Hapat e Parë drejt Punësimit</h4>
                    <p class="text-xs text-indigo-100 max-w-3xl leading-relaxed">
                        Sistemi ka regjistruar ndryshimin e statusit tuaj akademik si i diplomuar. Më poshtë keni udhëzimet e detajuara mbi tatimet e punës në Kosovë dhe mundësitë e lira për punë praktike.
                    </p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                    <!-- Tax Guidance -->
                    <div class="bg-white/10 p-5 rounded-2xl border border-white/15 space-y-3">
                        <h5 class="font-bold text-xs text-rksGold uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa-solid fa-percent"></i>
                            <span>Shkallët e Tatimit mbi Pagën (ATK)</span>
                        </h5>
                        <ul class="text-[11px] text-slate-200 space-y-2 font-sans leading-normal">
                            <li>• Pagat deri në <strong class="text-white">80 €:</strong> <span class="bg-emerald-500/20 text-emerald-300 font-bold px-1.5 py-0.5 rounded">0% tatim</span></li>
                            <li>• Pagat <strong class="text-white">80 € - 250 €:</strong> <span class="bg-amber-500/20 text-amber-300 font-bold px-1.5 py-0.5 rounded">4% tatim</span></li>
                            <li>• Pagat <strong class="text-white">250 € - 450 €:</strong> <span class="bg-orange-500/20 text-orange-300 font-bold px-1.5 py-0.5 rounded">8% tatim</span></li>
                            <li>• Pagat mbi <strong class="text-white">450 €:</strong> <span class="bg-red-500/20 text-red-300 font-bold px-1.5 py-0.5 rounded">10% tatim</span></li>
                            <li class="pt-2 text-[10px] text-slate-300 border-t border-white/10">Shënim: Pagesa juaj zbritet edhe për <strong class="text-white">5% kontribut pensional (Trusti)</strong>, të cilin punëdhënësi e dyfishon me 5% shtesë.</li>
                        </ul>
                    </div>
                    
                    <!-- Job Positions -->
                    <div class="bg-white/10 p-5 rounded-2xl border border-white/15 space-y-3">
                        <h5 class="font-bold text-xs text-rksGold uppercase tracking-wide flex items-center gap-1.5">
                            <i class="fa-solid fa-briefcase"></i>
                            <span>Punësimi i Parë i Subvencionuar</span>
                        </h5>
                        <p class="text-[11px] text-slate-200 leading-relaxed font-sans">
                            Qeveria e Kosovës subvencionon 100% të pagës minimale për 6 muajt e parë për të rinjtë 18-25 vjeç përmes platformës kombëtare <strong class="text-white">Superpuna</strong>.
                        </p>
                        <a href="https://superpuna.rks-gov.net/" target="_blank" class="block text-center bg-rksGold hover:bg-rksGoldHover text-rksBlue font-extrabold py-2.5 px-4 rounded-xl text-xs transition shadow-sm">
                            Hap Platformën Superpuna
                        </a>
                    </div>
                </div>
            </div>
            <i class="fa-solid fa-graduation-cap text-white/5 text-[150px] absolute right-5 -bottom-10 pointer-events-none"></i>
        </div>
    <?php endif; ?>

    <!-- 3. Document Tiles Grid Section -->
    <style>
    @keyframes alert-pulse-glow {
        0% {
            box-shadow: 0 0 5px rgba(239, 68, 68, 0.4);
            border-color: rgba(239, 68, 68, 0.5);
        }
        100% {
            box-shadow: 0 0 20px rgba(239, 68, 68, 0.9);
            border-color: rgba(239, 68, 68, 1);
        }
    }
    </style>
    <div class="space-y-4">
        <div class="flex justify-between items-center flex-wrap gap-2">
            <div>
                <h3 class="font-extrabold text-rksBlue text-xl md:text-2xl flex items-center gap-2">
                    <i class="fa-solid fa-table-cells-large text-rksGold"></i>
                    <span>Gridi i Dokumenteve dhe Obligimeve tuaja</span>
                </h3>
                <p class="text-xs text-slate-500">Klikoni mbi cilëndo kuti për të parë të dhënat e plota, statusin e skadimit dhe udhëzimet.</p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
            <?php foreach ($tiles_config as $type => $t): 
                $doc = $db_docs[$type] ?? null;
                
                // Expiry Check
                $days_left = 'Nuk aplikohet';
                $badge_text = 'Nuk ka të dhëna';
                $badge_class = 'bg-slate-100 text-slate-500';
                $status_desc = 'Jo i pajisur';
                $doc_number = $doc['document_number'] ?? '';
                $expiry_formatted = $doc['expiry_date'] ?? 'Jo aktive';
                
                // Restriction checks (Age & License)
                $is_locked = (($type === 'leja_kerrit' || $type === 'regjistrimi_kerrit') && ($user_age < 18 || !isset($db_docs['leja_kerrit'])));
                // Property tax restricted for minors
                if ($type === 'tatim_prone' && $user_age < 18) {
                    $is_locked = true;
                }
                
                // For other documents (like Schengen Visa, etc.), lock if not active in database
                if (!in_array($type, ['leternjoftimi', 'pasaporta'])) {
                    if (!$doc) {
                        $is_locked = true;
                        
                        // Exclude business documents if business owner
                        if ($is_business_owner && in_array($type, ['atk_taxes', 'certifikata_fiskale', 'libreza_sanitare', 'kontrata_qirase'])) {
                            $is_locked = false;
                        }
                        
                        // Exclude child vaccination if has children
                        if (!empty($children_u18) && $type === 'vaksinim_femijes') {
                            $is_locked = false;
                        }
                    }
                }
                
                if ($is_locked) {
                    if (!$doc && !in_array($type, ['leja_kerrit', 'regjistrimi_kerrit', 'tatim_prone'])) {
                        $status_desc = 'I bllokuar - Ky shërbim/dokument nuk është aktiv për llogarinë tuaj.';
                    } else {
                        $status_desc = ($type === 'leja_kerrit') ? 'Kërkohen testet teorike dhe praktike' : (($type === 'tatim_prone') ? 'Kërkohet mosha 18 vjeçare' : 'Kërkohet patentë shoferi');
                    }
                    $badge_text = 'E bllokuar';
                    $badge_class = 'bg-slate-200 text-slate-600 font-bold';
                    $days_left = 'Nuk aplikohet';
                    $expiry_formatted = 'Nuk aplikohet';
                } elseif ($doc) {
                    $expiry = $doc['expiry_date'];
                    $days_left = intval(round((strtotime($expiry) - strtotime(date('Y-m-d'))) / 86400));
                    $expiry_formatted = formatDateAl($expiry);
                    
                    if ($days_left > 30) {
                        $badge_text = 'E Rregullt';
                        $badge_class = 'bg-emerald-500 text-white font-bold';
                        $status_desc = 'Dokumenti është i rregullt dhe aktiv.';
                    } elseif ($days_left <= 30 && $days_left > 15) {
                        $badge_text = '30 Ditë (Gjelbër)';
                        $badge_class = 'bg-emerald-100 text-emerald-800 border border-emerald-300 font-bold';
                        $status_desc = 'Kujdes: dokumenti skadon së shpejti pas 30 ditësh.';
                    } elseif ($days_left <= 15 && $days_left > 7) {
                        $badge_text = '15 Ditë (Verdhë)';
                        $badge_class = 'bg-amber-100 text-amber-800 border border-amber-300 font-bold';
                        $status_desc = 'Vëmendje: dokumenti është pak në rrezik skadimi (15 ditë).';
                    } elseif ($days_left <= 7 && $days_left > 1) {
                        $badge_text = '7 Ditë (Kuqe)';
                        $badge_class = 'bg-red-100 text-red-800 border border-red-300 font-bold';
                        $status_desc = 'RREZIK: dokumenti skadon pas 7 ditëve! Veproni urgjentisht.';
                    } elseif ($days_left <= 1 && $days_left >= 0) {
                        $badge_text = 'Skadon Nesër!';
                        $badge_class = 'bg-red-500 text-white font-black animate-pulse';
                        $status_desc = 'RREZIK KRITIK: Dokumenti skadon nesër! Rinovoni menjëherë.';
                    } else {
                        $badge_text = 'E Skaduar';
                        $badge_class = 'bg-slate-800 text-white font-bold';
                        $status_desc = 'Dokumenti ka skaduar dhe është i pavlefshëm.';
                    }
                }
                
                // Click action
                $info_sanitized = addslashes($t['info']);
                $click_js = sprintf(
                     "openDocModal('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', %d)",
                     $type, $t['name'], $t['icon'], $t['bg'], $doc_number, $expiry_formatted, 
                     $days_left, $badge_text, $info_sanitized, $t['link_text'], $t['link'], $is_locked
                );

                // Determine styling based on expiration warning thresholds
                $tile_style = '';
                $tile_pulse_class = '';
                if (!$is_locked && $doc) {
                    if ($days_left <= 30 && $days_left > 15) {
                        $tile_style = 'box-shadow: 0 0 12px rgba(16, 185, 129, 0.4); border: 1.5px solid #10B981;';
                    } elseif ($days_left <= 15 && $days_left > 7) {
                        $tile_style = 'box-shadow: 0 0 12px rgba(245, 158, 11, 0.4); border: 1.5px solid #F59E0B;';
                    } elseif ($days_left <= 7 && $days_left > 1) {
                        $tile_style = 'box-shadow: 0 0 12px rgba(239, 68, 68, 0.4); border: 1.5px solid #EF4444;';
                    } elseif ($days_left <= 1 && $days_left >= 0) {
                        $tile_style = 'box-shadow: 0 0 20px rgba(239, 68, 68, 0.9); border: 2px solid #EF4444; animation: alert-pulse-glow 1s infinite alternate;';
                        $tile_pulse_class = 'animate-pulse';
                    }
                }
            ?>
                <!-- Tile Card -->
                <div onclick="<?php echo $click_js; ?>" 
                     style="<?php echo $tile_style; ?>"
                     class="aspect-square flex flex-col justify-between p-4 rounded-3xl transition relative shadow-sm border border-slate-100 cursor-pointer hover-lift overflow-hidden <?php echo $is_locked ? 'bg-slate-100/70 border-dashed border-slate-300 filter grayscale' : 'bg-white'; ?> <?php echo $tile_pulse_class; ?>">
                    
                    <!-- Icon and Status Badge -->
                    <div class="flex justify-between items-start">
                        <div class="bg-gradient-to-br <?php echo $t['bg']; ?> p-2.5 rounded-2xl text-white text-lg">
                            <i class="fa-solid <?php echo $t['icon']; ?>"></i>
                        </div>
                        <?php if ($is_locked): ?>
                            <span class="text-[9px] font-black uppercase text-slate-400 bg-slate-200 px-2 py-0.5 rounded-full flex items-center gap-0.5">
                                <i class="fa-solid fa-lock"></i> Locked
                            </span>
                        <?php else: ?>
                            <span class="text-[8px] font-extrabold uppercase px-2 py-0.5 rounded-full <?php echo $badge_class; ?>">
                                <?php echo $badge_text; ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Label / Number -->
                    <div class="space-y-1">
                        <h4 class="font-extrabold text-xs text-rksBlue truncate"><?php echo $t['name']; ?></h4>
                        <?php if ($is_locked): ?>
                            <p class="text-[9px] text-slate-400 font-bold truncate">I bllokuar</p>
                        <?php else: ?>
                            <p class="text-[9px] text-slate-400 font-sans truncate"><?php echo $doc_number ? $doc_number : 'Shto dokumentin'; ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Decorative locked overlay visual helper -->
                    <?php if ($is_locked): ?>
                        <div class="absolute inset-0 bg-slate-900/5 flex items-center justify-center pointer-events-none">
                            <i class="fa-solid fa-lock text-slate-300 text-3xl opacity-20"></i>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 4. Lower Columns Grid: Checklist, Parent Extracts, Testing Corner -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Cols: Checklist and Details -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Active Proactive checklists -->
            <div class="space-y-4">
                <h3 class="font-extrabold text-rksBlue text-lg flex items-center gap-2">
                    <i class="fa-solid fa-clipboard-list text-rksGold"></i>
                    <span>Çfarë duhet të bëni tjetër? (Shërbimet Proaktive)</span>
                </h3>

                <?php if (empty($active_events)): ?>
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8 text-center space-y-4">
                        <div class="bg-emerald-50 text-emerald-500 w-14 h-14 rounded-full flex items-center justify-center mx-auto text-2xl">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        <h4 class="font-bold text-slate-700 text-base" id="allClearTitle">Gjithçka është në rregull!</h4>
                        <p class="text-slate-500 text-xs max-w-sm mx-auto" id="allClearDesc">
                            Sistemi nuk ka gjetur asnjë ngjarje të jetës që kërkon veprime nga ana juaj. Të gjitha dokumentet tuaja janë të përditësuara.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($active_events as $ev): 
                            if (intval($ev['event_id']) === 5 && $user['gender'] !== 'F') {
                                continue;
                            }
                            // Fetch progress
                            $stmtProgress = $pdo->prepare("
                                SELECT 
                                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                                    COUNT(*) as total
                                FROM citizen_steps 
                                WHERE citizen_event_id = ?
                            ");
                            $stmtProgress->execute([$ev['citizen_event_id']]);
                            $prog = $stmtProgress->fetch();
                            
                            $percent = 0;
                            if ($prog && $prog['total'] > 0) {
                                $percent = round(($prog['completed'] / $prog['total']) * 100);
                            }
                        ?>
                            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 hover-lift transition space-y-4">
                                <div class="flex justify-between items-start gap-4">
                                    <div class="space-y-1">
                                        <span class="bg-indigo-50 text-indigo-700 font-extrabold text-[9px] uppercase px-2.5 py-0.5 rounded-full">
                                            <?php echo strtoupper($ev['category']); ?>
                                        </span>
                                        <h4 class="font-extrabold text-base text-rksBlue"><?php echo htmlspecialchars($ev['title']); ?></h4>
                                        <p class="text-[10px] text-slate-400">Gjeneruar më: <?php echo formatDateAl($ev['triggered_at'] ?? $ev['scheduled_date']); ?></p>
                                    </div>
                                    <button class="btn-tts bg-slate-100 hover:bg-slate-200 text-slate-700 p-2 rounded-lg text-xs" data-text="<?php echo htmlspecialchars($ev['title'] . ". " . $ev['description']); ?>">
                                        <i class="fa-solid fa-ear-listen text-rksBlue"></i>
                                    </button>
                                </div>

                                <p class="text-slate-600 text-xs leading-relaxed"><?php echo htmlspecialchars($ev['description']); ?></p>

                                <div class="space-y-1">
                                    <div class="flex justify-between text-[11px] font-bold text-slate-500">
                                        <span>Statusi i Procedurave</span>
                                        <span class="text-rksBlue font-sans"><?php echo $percent; ?>% (<?php echo $prog['completed'] . '/' . $prog['total']; ?> hapa)</span>
                                    </div>
                                    <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden border border-slate-200">
                                        <div class="bg-rksBlue h-full rounded-full transition-all" style="width: <?php echo $percent; ?>%"></div>
                                    </div>
                                </div>

                                <div class="flex justify-end pt-2">
                                    <a href="event-detail.php?id=<?php echo $ev['citizen_event_id']; ?>" class="bg-rksGold hover:bg-rksGoldHover text-rksBlue font-extrabold py-2 px-5 rounded-lg text-xs transition flex items-center gap-1.5 shadow-sm">
                                        <span>Shiko Hapat Administrativë</span>
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Parent-Child Birth Extracts Access -->
            <?php if (!empty($children_u18)): ?>
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
                    <h3 class="font-extrabold text-rksBlue text-lg flex items-center gap-2 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-children text-rksGold text-xl"></i>
                        <span>Ekstraktet e Fëmijëve (Aksesi i Prindit)</span>
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Si prind ose kujdestar ligjor, ju keni të drejtë të shkarkoni certifikatat e lindjes dhe ekstraktet dixhitale për fëmijët nën moshën 18 vjeç:</p>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <?php foreach ($children_u18 as $child): 
                            $child_age = date_diff(date_create($child['birth_date']), date_create('now'))->y;
                        ?>
                            <div class="p-4 rounded-xl border border-slate-100 bg-slate-50 flex justify-between items-center hover-lift transition">
                                <div class="space-y-1.5">
                                    <p class="font-extrabold text-xs text-slate-800"><?php echo htmlspecialchars($child['full_name']); ?></p>
                                    <p class="text-[10px] text-slate-400 font-sans">ID: <?php echo htmlspecialchars($child['personal_number']); ?></p>
                                    <p class="text-[10px] text-slate-400 font-sans">Mosha: <?php echo $child_age; ?> vjeç (Datëlindja: <?php echo formatDateAl($child['birth_date']); ?>)</p>
                                </div>
                                <button onclick="downloadBirthExtract('<?php echo htmlspecialchars($child['full_name']); ?>', '<?php echo htmlspecialchars($child['personal_number']); ?>', '<?php echo formatDateAl($child['birth_date']); ?>')" class="bg-rksBlue hover:bg-rksBlueDark text-white font-extrabold py-2 px-3 rounded-lg text-[10px] transition flex items-center gap-1 shadow-sm">
                                    <i class="fa-solid fa-file-pdf"></i>
                                    <span>Shkarko</span>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>

        <!-- Right Col: Preferences, Timeline and Testing Simulation Console -->
        <div class="space-y-6">

            <!-- Testing Simulation Console -->
            <div class="bg-gradient-to-br from-slate-900 to-indigo-950 rounded-2xl p-5 text-white shadow-sm space-y-4 border-l-4 border-rksGold">
                <h4 class="font-extrabold text-sm text-rksGold uppercase tracking-wide flex items-center gap-1.5">
                    <i class="fa-solid fa-flask"></i>
                    <span>Këndi i Simulimeve (Për Testim)</span>
                </h4>
                <p class="text-[10px] text-slate-400 leading-normal">Përdorni butonat e mëposhtëm për të simuluar ngjarje jetësore direkt në llogarinë tuaj pa pasur nevojë të hapni panelin e adminit:</p>
                
                <div class="space-y-2 pt-1.5">
                    <a href="?simulate_event=graduate" class="block text-center bg-white/10 hover:bg-white/20 text-white border border-white/25 py-2 px-4 rounded-xl text-xs font-bold transition">
                        🎓 Simulo Diplomimin
                    </a>
                    <a href="?simulate_event=newborn" class="block text-center bg-white/10 hover:bg-white/20 text-white border border-white/25 py-2 px-4 rounded-xl text-xs font-bold transition">
                        👶 Simulo Regjistrimin e Foshnjës
                    </a>
                    <a href="?simulate_event=reset_expirations" class="block text-center bg-amber-500 hover:bg-amber-600 text-slate-950 py-2 px-4 rounded-xl text-xs font-black transition">
                        ⏳ Simulo Skadimet (Reset: 30, 15, 7, 1 ditë)
                    </a>
                </div>
            </div>

            <!-- Timeline of Future Milestones (Predictive display) -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 space-y-4">
                <h4 class="font-bold text-rksBlue text-sm flex items-center gap-2">
                    <i class="fa-solid fa-calendar-day text-rksGold"></i>
                    <span>Kalendari Proaktiv i Jetës Suaj</span>
                </h4>
                
                <div class="relative pl-6 space-y-5 before:content-[''] before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-100">
                    
                    <!-- Milestone 1 -->
                    <div class="relative">
                        <span class="absolute -left-6 top-1.5 w-3.5 h-3.5 rounded-full bg-rksBlue border-4 border-white shadow"></span>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 text-[11px] leading-relaxed">
                            <p class="font-bold text-rksBlue">Përtëritja e Letërnjoftimit</p>
                            <p class="text-slate-400 font-sans mt-0.5">Afati: <?php echo formatDateAl($user['id_expiry_date']); ?></p>
                            <span class="mt-1 inline-block bg-sky-50 text-sky-700 text-[9px] font-bold px-2 py-0.5 rounded-full">30 ditë para do të njoftoheni automatikisht</span>
                        </div>
                    </div>

                    <!-- Milestone 2 -->
                    <?php if (date('Y') - date('Y', strtotime($user['birth_date'])) < 65): 
                        $retireYear = date('Y', strtotime($user['birth_date'])) + 65;
                        $retireDate = $retireYear . '-' . date('m-d', strtotime($user['birth_date']));
                    ?>
                        <div class="relative">
                            <span class="absolute -left-6 top-1.5 w-3.5 h-3.5 rounded-full bg-slate-300 border-4 border-white shadow"></span>
                            <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 text-[11px] leading-relaxed">
                                <p class="font-bold text-slate-600">Mbushja e Moshës për Pension (65 vjet)</p>
                                <p class="text-slate-400 font-sans mt-0.5">Më: <?php echo formatDateAl($retireDate); ?></p>
                                <span class="mt-1 inline-block bg-slate-100 text-slate-600 text-[9px] font-semibold px-2 py-0.5 rounded-full">Sistemi do të përgatisë dokumentacionin</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Profile Settings Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 space-y-4">
                <h4 class="font-bold text-rksBlue text-sm flex items-center gap-2">
                    <i class="fa-solid fa-gears text-rksGold"></i>
                    <span>Preferencat e Njoftimeve</span>
                </h4>
                
                <div class="space-y-2 pt-1 text-xs">
                    <div class="flex items-center justify-between p-2 bg-slate-50 rounded-lg border border-slate-100">
                        <span class="font-semibold text-slate-700">Email</span>
                        <span class="bg-emerald-100 text-emerald-800 text-[9px] font-bold px-2 py-0.5 rounded">AKTIV</span>
                    </div>

                    <div class="flex items-center justify-between p-2 bg-slate-50 rounded-lg border border-slate-100">
                        <span class="font-semibold text-slate-700">SMS</span>
                        <span class="bg-emerald-100 text-emerald-800 text-[9px] font-bold px-2 py-0.5 rounded">AKTIV</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- Document Details Modal overlay -->
<div id="documentModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl relative border border-slate-100 scale-95 transition-transform duration-300 m-4">
        <!-- Close Button -->
        <button onclick="closeDocModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-lg">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <!-- Modal Content -->
        <div id="modalContent" class="space-y-4"></div>
    </div>
</div>

<!-- Fullscreen Earthquake Modal -->
<div id="earthquakeModal" class="fixed inset-0 bg-red-900/95 backdrop-blur-md z-[9999] flex items-center justify-center hidden">
    <div class="text-center text-white p-6 space-y-6 max-w-lg w-full">
        <div class="bg-white text-red-600 w-24 h-24 rounded-full flex items-center justify-center mx-auto text-5xl shadow-2xl animate-bounce">
            <i class="fa-solid fa-house-crack"></i>
        </div>
        <h2 class="text-3xl md:text-5xl font-black tracking-widest uppercase text-yellow-300 animate-pulse">ALARM TËRMETI</h2>
        <p class="text-lg md:text-xl font-bold uppercase tracking-wider">Republika e Kosovës</p>
        
        <div class="bg-black/40 p-6 rounded-3xl border border-red-500 space-y-2">
            <p class="text-xs text-red-300 uppercase tracking-widest font-black">Njoftim Urgjent</p>
            <p id="eqMessage" class="text-sm md:text-base font-semibold leading-relaxed"></p>
        </div>

        <div class="space-y-1">
            <p class="text-xs text-red-200 uppercase tracking-widest font-bold">Koha e Mbetur deri në Goditje</p>
            <p id="eqCountdown" class="text-5xl md:text-7xl font-mono font-black text-yellow-300">30s</p>
        </div>

        <p class="text-xs text-red-300 font-bold uppercase tracking-wide">Udhëzim: Futuni nën tavolinë, largohuni nga dritaret, ruani qetësinë!</p>
    </div>
</div>

<!-- Scripts for Modal, Simulated Download and Emergency Polling -->
<script>
// Expose PHP child lists and immunization data to client-side JS
const childrenList = <?php echo json_encode($children_u18); ?>;
const childVaccines = <?php echo json_encode($child_vaccines_map); ?>;

// Document modal trigger helper
function openDocModal(type, name, icon, bg, number, expiry, daysLeft, status, info, actionText, actionLink, isLocked) {
    const modal = document.getElementById('documentModal');
    const modalContent = document.getElementById('modalContent');
    
    let badgeClass = 'bg-slate-100 text-slate-700';
    let pulseHtml = '';
    
    if (isLocked) {
        badgeClass = 'bg-red-100 text-red-800 font-bold';
    } else {
        if (daysLeft === 'Nuk aplikohet') {
            badgeClass = 'bg-slate-100 text-slate-700 font-semibold';
        } else {
            const dl = parseInt(daysLeft);
            if (isNaN(dl)) {
                badgeClass = 'bg-emerald-500 text-white font-bold';
            } else if (dl > 30) {
                badgeClass = 'bg-emerald-500 text-white font-bold';
            } else if (dl <= 30 && dl > 15) {
                badgeClass = 'bg-emerald-100 text-emerald-800 border border-emerald-300 font-bold';
            } else if (dl <= 15 && dl > 7) {
                badgeClass = 'bg-amber-100 text-amber-800 border border-amber-300 font-bold';
            } else if (dl <= 7 && dl > 1) {
                badgeClass = 'bg-red-100 text-red-800 border border-red-300 font-bold';
            } else if (dl <= 1 && dl >= 0) {
                badgeClass = 'bg-red-500 text-white font-black';
                pulseHtml = '<span class="flex h-2 w-2 relative inline-block mr-1"><span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span><span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span></span>';
            } else {
                badgeClass = 'bg-slate-700 text-white font-bold';
            }
        }
    }

    const strictDocs = ['leternjoftimi', 'pasaporta', 'leja_kerrit', 'regjistrimi_kerrit'];
    const isRenewalLocked = strictDocs.includes(type) && daysLeft !== 'Nuk aplikohet' && parseInt(daysLeft) > 30;

    let vaccineFormHtml = '';
    if (type === 'vaksinim_femijes') {
        let childrenStatusHtml = '';
        if (childrenList && childrenList.length > 0) {
            childrenStatusHtml += `
                <div class="space-y-3 max-h-[160px] overflow-y-auto pr-1">
                    <h4 class="text-[10px] font-extrabold text-rksBlue uppercase tracking-wider">Statusi i Vaksinimit të Fëmijëve</h4>
            `;
            childrenList.forEach(child => {
                const vaccines = childVaccines[child.id] || [];
                let vaccineRows = '';
                if (vaccines.length > 0) {
                    vaccines.forEach(v => {
                        vaccineRows += `
                            <div class="bg-white p-2 rounded-lg border border-slate-100 text-[9px] space-y-0.5 font-sans">
                                <div class="flex justify-between font-bold text-slate-800">
                                    <span>${v.document_name}</span>
                                    <span class="text-emerald-600 font-extrabold">Aktive</span>
                                </div>
                                <div class="text-slate-400">${v.additional_info}</div>
                                <div class="text-red-500 font-bold">Radhës: ${v.expiry_date}</div>
                            </div>
                        `;
                    });
                } else {
                    vaccineRows = `
                        <p class="text-[9px] text-slate-400 italic pl-1">Nuk ka vaksina të regjistruara.</p>
                    `;
                }
                
                childrenStatusHtml += `
                    <div class="bg-indigo-50/30 p-2.5 rounded-xl border border-indigo-100/50 space-y-1.5">
                        <div class="flex justify-between items-center">
                            <span class="font-extrabold text-[11px] text-slate-800">${child.full_name}</span>
                            <span class="text-[8px] text-slate-400 font-sans">ID: ${child.personal_number}</span>
                        </div>
                        <div class="space-y-1">${vaccineRows}</div>
                    </div>
                `;
            });
            childrenStatusHtml += `</div>`;
        } else {
            childrenStatusHtml = `<p class="text-[10px] text-slate-400 italic">Nuk keni fëmijë të regjistruar në sistem.</p>`;
        }

        let childSelectHtml = '';
        if (childrenList && childrenList.length > 0) {
            childSelectHtml = `
                <div>
                    <label class="block text-[9px] font-bold text-slate-500 uppercase">Zgjedh Fëmijën*</label>
                    <select name="child_id" required class="w-full border border-slate-200 rounded-lg p-1.5 text-[10px] bg-white font-semibold">
                        ${childrenList.map(c => `<option value="${c.id}">${c.full_name} (${c.personal_number})</option>`).join('')}
                    </select>
                </div>
            `;
        }

        vaccineFormHtml = `
            <div class="space-y-3 pt-2 border-t border-slate-100">
                ${childrenStatusHtml}
                
                <div class="bg-indigo-50/70 p-3.5 rounded-xl border border-indigo-100 space-y-2 mt-2">
                    <h4 class="text-[10px] font-extrabold text-rksBlue flex items-center gap-1">
                        <i class="fa-solid fa-syringe text-rksGold animate-pulse"></i>
                        <span>Regjistro Vaksinën e Re</span>
                    </h4>
                    <form id="vaccineRegisterForm" onsubmit="submitVaccine(event)" class="space-y-2">
                        <input type="hidden" name="document_type" value="${type}">
                        ${childSelectHtml}
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[9px] font-bold text-slate-500 uppercase">Lloji i Vaksinës</label>
                                <select name="vaccine_name" required class="w-full border border-slate-200 rounded-lg p-1 text-[9px] bg-white font-semibold">
                                    <option value="DTP (Difteria, Tetanusi, Pertusi)">DTP (Difteria, Tetanusi, Pertusi)</option>
                                    <option value="MMR (Fruthi, Rubeola, Parotiti)">MMR (Fruthi, Rubeola, Parotiti)</option>
                                    <option value="Polio (Sabin/Salk)">Polio (Sabin/Salk)</option>
                                    <option value="HepB (Hepatiti B)">HepB (Hepatiti B)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[9px] font-bold text-slate-500 uppercase">Data e Dhënies</label>
                                <input type="date" name="vaccination_date" required value="${new Date().toISOString().split('T')[0]}" class="w-full border border-slate-200 rounded-lg p-1 text-[9px] bg-white font-semibold font-sans">
                            </div>
                        </div>
                        <button type="submit" id="vaccineBtn" class="w-full bg-rksBlue hover:bg-rksBlueDark text-white font-bold py-1.5 rounded-lg text-[9px] transition shadow-sm flex items-center justify-center gap-1">
                            <i class="fa-solid fa-check-double text-[8px]"></i>
                            <span>Ruaj & Dërgo Konfirmimin në Email</span>
                        </button>
                    </form>
                    <div id="vaccineMsg" class="hidden text-[9px] font-bold text-center mt-1"></div>
                </div>
            </div>
        `;
    } else if (type === 'vaksinim_kafshve') {
        vaccineFormHtml = `
            <div class="bg-indigo-50/70 p-3.5 rounded-xl border border-indigo-100 space-y-2 mt-3">
                <h4 class="text-[10px] font-extrabold text-rksBlue flex items-center gap-1">
                    <i class="fa-solid fa-syringe text-rksGold animate-pulse"></i>
                    <span>Regjistro Vaksinën e Kafshës</span>
                </h4>
                <form id="vaccineRegisterForm" onsubmit="submitVaccine(event)" class="space-y-2">
                    <input type="hidden" name="document_type" value="${type}">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[9px] font-bold text-slate-500 uppercase">Lloji i Vaksinës</label>
                            <select name="vaccine_name" required class="w-full border border-slate-200 rounded-lg p-1 text-[9px] bg-white font-semibold">
                                <option value="Tërbimi (Rabies Vaccine)">Tërbimi (Rabies Vaccine)</option>
                                <option value="Parvovirus & DHPPI">Parvovirus & DHPPI</option>
                                <option value="Lymi (Lyme Disease)">Lymi (Lyme Disease)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[9px] font-bold text-slate-500 uppercase">Data e Dhënies</label>
                            <input type="date" name="vaccination_date" required value="${new Date().toISOString().split('T')[0]}" class="w-full border border-slate-200 rounded-lg p-1 text-[9px] bg-white font-semibold font-sans">
                        </div>
                    </div>
                    <button type="submit" id="vaccineBtn" class="w-full bg-rksBlue hover:bg-rksBlueDark text-white font-bold py-1.5 rounded-lg text-[9px] transition shadow-sm flex items-center justify-center gap-1">
                        <i class="fa-solid fa-check-double text-[8px]"></i>
                        <span>Ruaj & Dërgo Konfirmimin në Email</span>
                    </button>
                </form>
                <div id="vaccineMsg" class="hidden text-[9px] font-bold text-center mt-1"></div>
            </div>
        `;
    }

    let html = `
        <div class="flex items-center gap-4 border-b border-slate-100 pb-4">
            <div class="bg-gradient-to-br ${bg} p-4 rounded-2xl text-white text-2xl">
                <i class="fa-solid ${icon}"></i>
            </div>
            <div>
                <h3 class="text-xl font-extrabold text-rksBlue">${name}</h3>
                <p class="text-xs text-slate-400 font-sans">Detajet e Dokumentit Shtetëror</p>
            </div>
        </div>
        
        <div class="space-y-3 pt-2">
            <div class="grid grid-cols-2 gap-4 text-xs">
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <p class="text-slate-400 font-bold uppercase text-[9px]">Numri i Dokumentit</p>
                    <p class="font-bold text-slate-800 mt-0.5 truncate">${number || 'Nuk ka të dhëna'}</p>
                </div>
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <p class="text-slate-400 font-bold uppercase text-[9px]">Data e Skadimit</p>
                    <p class="font-bold text-slate-800 mt-0.5 truncate">${expiry || 'Nuk ka të dhëna'}</p>
                </div>
            </div>

            <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 flex items-center justify-between text-xs">
                <span class="font-bold text-slate-500">Statusi i Afatit</span>
                <span class="inline-flex items-center px-3 py-1 rounded-full ${badgeClass}">
                    ${pulseHtml} ${status}
                </span>
            </div>

            <div class="bg-indigo-50/50 p-4 rounded-2xl border border-indigo-100/50 space-y-2">
                <h4 class="text-xs font-extrabold text-rksBlue flex items-center gap-1">
                    <i class="fa-solid fa-circle-question text-rksGold"></i>
                    <span>Çfarë duhet të bëni tjetër?</span>
                </h4>
                <p class="text-xs text-slate-600 leading-relaxed">${info}</p>
            </div>

            ${vaccineFormHtml}
        </div>

        <div class="pt-4 flex gap-3">
            <button onclick="closeDocModal()" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 px-4 rounded-xl text-xs transition">
                Mbyll
            </button>
            ${(!isLocked && actionLink && actionLink !== '#') ? `
                ${isRenewalLocked ? `
                    <button disabled class="flex-1 bg-slate-100 text-slate-400 font-extrabold py-2.5 px-4 rounded-xl text-xs text-center cursor-not-allowed border border-slate-200" title="Rinovimi lejohet vetëm 30 ditë para skadimit">
                        <i class="fa-solid fa-lock text-[10px] mr-1"></i>
                        <span>Aplikimi hapet para 30 ditëve</span>
                    </button>
                ` : `
                    <a href="${actionLink}" target="_blank" class="flex-1 bg-rksGold hover:bg-rksGoldHover text-rksBlue font-extrabold py-2.5 px-4 rounded-xl text-xs text-center transition flex items-center justify-center gap-1 shadow-sm">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                        <span>${actionText || 'Shko te Shërbimi'}</span>
                    </a>
                `}
            ` : ''}
        </div>
    `;

    modalContent.innerHTML = html;
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.classList.remove('opacity-0');
        modal.querySelector('.scale-95').classList.remove('scale-95');
    }, 10);
}

function submitVaccine(event) {
    event.preventDefault();
    const form = $(event.target);
    const btn = form.find('#vaccineBtn');
    const msgEl = $('#vaccineMsg');
    
    btn.prop('disabled', true).text('Duke ruajtur dhe dërguar email...');
    
    $.ajax({
        url: '../api/register-vaccine.php',
        type: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function(response) {
            btn.prop('disabled', false).html('<i class="fa-solid fa-check-double text-[9px]"></i> <span>Ruaj & Dërgo Konfirmimin në Email</span>');
            msgEl.removeClass('hidden text-red-500 text-green-600');
            if (response.success) {
                msgEl.addClass('text-green-600').text(response.message);
                setTimeout(function() {
                    location.reload();
                }, 2000);
            } else {
                msgEl.addClass('text-red-500').text(response.message);
            }
        },
        error: function() {
            btn.prop('disabled', false).html('<i class="fa-solid fa-check-double text-[9px]"></i> <span>Ruaj & Dërgo Konfirmimin në Email</span>');
            msgEl.removeClass('hidden text-green-600').addClass('text-red-500').text('Gabim në rrjet. Provo përsëri.');
        }
    });
}

function closeDocModal() {
    const modal = document.getElementById('documentModal');
    modal.classList.add('opacity-0');
    modal.querySelector('.bg-white').classList.add('scale-95');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Child birth extract download simulation helper
function downloadBirthExtract(name, personalNumber, birthDate) {
    const printWindow = window.open('', '_blank', 'width=800,height=900');
    const today = new Date().toLocaleDateString('sq-AL');
    
    let html = `
    <html>
    <head>
        <title>Ekstrakti i Lindjes - ${name}</title>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;700;900&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Outfit', sans-serif; padding: 40px; color: #0b2545; background-color: #fafbfc; }
            .border-wrap { border: 15px double #0b2545; padding: 30px; border-radius: 10px; background: #ffffff; position: relative; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
            .header { text-align: center; border-bottom: 3px solid #ffc72c; pb: 20px; margin-bottom: 30px; }
            .coat { width: 90px; height: auto; margin-bottom: 10px; }
            h1 { font-size: 24px; font-weight: 900; margin: 5px 0; text-transform: uppercase; letter-spacing: 1px; }
            h2 { font-size: 14px; font-weight: 700; color: #ffc72c; margin: 0 0 15px; letter-spacing: 2px; }
            .field-row { display: flex; border-bottom: 1px solid #e2e8f0; padding: 10px 0; font-size: 13px; }
            .field-label { width: 250px; font-weight: bold; color: #64748b; text-transform: uppercase; font-size: 11px; }
            .field-value { font-weight: 800; font-size: 14px; color: #0b2545; }
            .seal-row { display: flex; justify-content: space-between; align-items: center; margin-top: 40px; }
            .stamp { width: 120px; opacity: 0.8; }
            .barcode { font-family: monospace; font-size: 11px; color: #64748b; letter-spacing: 3px; }
            .stamp-container { text-align: center; }
            .stamp-title { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #64748b; margin-top: 5px; }
            @media print {
                body { background: none; padding: 0; }
                .border-wrap { border: 15px double #0b2545; box-shadow: none; }
            }
        </style>
    </head>
    <body>
        <div class="border-wrap">
            <div class="header">
                <!-- Kosovo Shield Crest (Vector simulated) -->
                <svg width="70" height="75" viewBox="0 0 100 100" style="margin: 0 auto 10px; display:block;">
                    <path d="M50 5C50 5 85 10 85 45C85 75 50 95 50 95C50 95 15 75 15 45C15 10 50 5 50 5Z" fill="#1E3A8A" stroke="#FFC72C" stroke-width="4"/>
                    <circle cx="50" cy="18" r="3" fill="#FFFFFF"/>
                    <circle cx="38" cy="22" r="3" fill="#FFFFFF"/>
                    <circle cx="62" cy="22" r="3" fill="#FFFFFF"/>
                    <circle cx="50" cy="35" r="3" fill="#FFFFFF"/>
                    <path d="M35 48L42 45L48 48L53 45L60 45L65 52L62 60L55 65L48 68L42 65L35 58L32 52Z" fill="#FFC72C"/>
                </svg>
                <h1>REPUBLIKA E KOSOVËS</h1>
                <h2>EKSTRAKTI I LINDJES / BIRTH EXTRACT</h2>
            </div>
            
            <div class="field-row">
                <div class="field-label">Numri Personal / Personal Number:</div>
                <div class="field-value">${personalNumber}</div>
            </div>
            <div class="field-row">
                <div class="field-label">Emri i plotë / Full Name:</div>
                <div class="field-value">${name}</div>
            </div>
            <div class="field-row">
                <div class="field-label">Data e Lindjes / Date of Birth:</div>
                <div class="field-value">${birthDate}</div>
            </div>
            <div class="field-row">
                <div class="field-label">Vendi i Lindjes / Place of Birth:</div>
                <div class="field-value">Prishtinë, Republika e Kosovës</div>
            </div>
            <div class="field-row">
                <div class="field-label">Shtetësia / Nationality:</div>
                <div class="field-value">Kosovar / Kosovan</div>
            </div>
            <div class="field-row">
                <div class="field-label">Gjinia / Gender:</div>
                <div class="field-value">M</div>
            </div>
            
            <div class="seal-row">
                <div>
                    <div class="barcode">||||| | ||||| | ||||| | ||||| | |||||</div>
                    <div style="font-size: 10px; color: #64748b; font-family: monospace; margin-top: 5px;">ARC-RKS-SEC-99818</div>
                </div>
                <div class="stamp-container">
                    <svg width="60" height="60" viewBox="0 0 100 100" style="opacity: 0.85;">
                        <circle cx="50" cy="50" r="45" fill="none" stroke="#1E3A8A" stroke-width="3" stroke-dasharray="4"/>
                        <circle cx="50" cy="50" r="35" fill="none" stroke="#1E3A8A" stroke-width="1.5"/>
                        <text x="50" y="47" font-size="7" font-weight="bold" fill="#1E3A8A" text-anchor="middle">AGJENCIA E</text>
                        <text x="50" y="55" font-size="7" font-weight="bold" fill="#1E3A8A" text-anchor="middle">REGJISTRIMIT CIVIL</text>
                        <text x="50" y="63" font-size="5" fill="#64748b" text-anchor="middle">PRISHTINË</text>
                    </svg>
                    <div class="stamp-title">Vula Dixhitale ARC</div>
                </div>
            </div>
            
            <div style="margin-top: 30px; font-size: 10px; text-align: center; color: #64748b;">
                Ky dokument është gjeneruar automatikisht përmes e-Kosova me saktësi 100% dhe nuk kërkon nënshkrim fizik.<br>
                Data e Shkarkimit: ${today}
            </div>
        </div>
    </body>
    </html>
    `;
    
    printWindow.document.write(html);
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => {
        printWindow.print();
    }, 500);
}

// -------------------------------------------------------------
// EMERGENCY ALERTS REAL-TIME POLLING ENGINE
// -------------------------------------------------------------
let activeAlarmId = null;
let sirenOsc = null;
let sirenContext = null;

// Synthesize physical wailing warning siren using Web Audio API
function startSiren() {
    try {
        if (sirenContext) return; // already running
        
        sirenContext = new (window.AudioContext || window.webkitAudioContext)();
        
        const osc = sirenContext.createOscillator();
        const lfo = sirenContext.createOscillator();
        const lfoGain = sirenContext.createGain();
        const mainGain = sirenContext.createGain();
        
        osc.type = 'sawtooth';
        osc.frequency.value = 500; // base
        
        lfo.type = 'sine';
        lfo.frequency.value = 1.2; // frequency modulation cycles per sec
        lfoGain.gain.value = 180; // depth
        
        mainGain.gain.setValueAtTime(0.0, sirenContext.currentTime);
        mainGain.gain.linearRampToValueAtTime(0.25, sirenContext.currentTime + 0.1);
        
        lfo.connect(lfoGain);
        lfoGain.connect(osc.frequency);
        
        osc.connect(mainGain);
        mainGain.connect(sirenContext.destination);
        
        lfo.start();
        osc.start();
        
        sirenOsc = { osc, lfo, mainGain };
    } catch(e) {
        console.error("Audio Context initialization failed/blocked:", e);
    }
}

function stopSiren() {
    if (sirenContext && sirenOsc) {
        try {
            sirenOsc.mainGain.gain.setValueAtTime(sirenOsc.mainGain.gain.value, sirenContext.currentTime);
            sirenOsc.mainGain.gain.linearRampToValueAtTime(0.0, sirenContext.currentTime + 0.2);
            setTimeout(() => {
                sirenOsc.osc.stop();
                sirenOsc.lfo.stop();
                sirenContext.close();
                sirenContext = null;
                sirenOsc = null;
            }, 300);
        } catch(e) {}
    }
}

// Polling Loop
function pollEmergencies() {
    $.getJSON('../api/check-emergencies.php', function(data) {
        if (data && data.success) {
            const alarms = data.alarms;
            const container = $('#emergencyAlertContainer');
            
            // Filter out earthquake to check if any exists
            const eq = alarms.find(a => a.type === 'earthquake');
            
            if (eq) {
                // Handle earthquake modal
                $('#earthquakeModal').removeClass('hidden');
                $('#eqMessage').text(eq.message);
                
                if (eq.seconds_remaining > 0) {
                    $('#eqCountdown').text(eq.seconds_remaining + 's');
                } else {
                    $('#eqCountdown').text('TANI! Kujdes!');
                }
                
                // Play Siren & TTS once per alarm ID
                if (activeAlarmId !== eq.id) {
                    activeAlarmId = eq.id;
                    startSiren();
                    speakText("Vëmendje! Alarm emergjent tërmeti! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!");
                }
            } else {
                // No active earthquake, hide modal & stop siren
                $('#earthquakeModal').addClass('hidden');
                stopSiren();
                activeAlarmId = null;
            }
            
            // Handle other weather alarms (storm / rain)
            const weatherAlarms = alarms.filter(a => a.type !== 'earthquake');
            if (weatherAlarms.length > 0) {
                container.removeClass('hidden').empty();
                weatherAlarms.forEach(function(alarm) {
                    const isStorm = (alarm.type === 'storm');
                    const bgClass = isStorm ? 'bg-gradient-to-r from-red-600 to-red-800 text-white border-b-4 border-red-900' : 'bg-gradient-to-r from-amber-500 to-orange-600 text-white border-b-4 border-orange-700';
                    const badgeClass = isStorm ? 'bg-black/25 text-white border-white/20' : 'bg-white/25 text-white border-white/20';
                    const icon = isStorm ? 'fa-cloud-bolt animate-pulse' : 'fa-cloud-showers-heavy';
                    
                    const alertHtml = `
                        <div class="${bgClass} rounded-2xl p-5 shadow-lg relative overflow-hidden flex flex-col md:flex-row justify-between items-center gap-4 border border-white/10">
                            <div class="relative z-10 flex items-start gap-4 flex-grow">
                                <div class="bg-white/15 p-3.5 rounded-2xl text-2xl">
                                    <i class="fa-solid ${icon}"></i>
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="${badgeClass} border font-black text-[9px] uppercase tracking-widest px-2.5 py-0.5 rounded-full">
                                            ${isStorm ? 'ALARM METEOROLOGJIK (Rrezik i Kuq)' : 'Parashikim Moti (Alarm i Verdhë)'}
                                        </span>
                                        <span class="bg-white text-slate-800 font-black text-[9px] uppercase tracking-widest px-2 py-0.5 rounded-full">
                                            Komuna: ${alarm.municipality}
                                        </span>
                                    </div>
                                    <h4 class="font-black text-base md:text-lg">${isStorm ? 'STUHI E RËNDË E AFROHET (12 ORË)' : 'RESHJE TË MËDHA SHIU (7 DITË)'}</h4>
                                    <p class="text-xs text-white/90 max-w-2xl leading-relaxed font-semibold">${alarm.message}</p>
                                </div>
                            </div>
                            <div class="flex gap-2 shrink-0 z-10">
                                <button class="btn-tts bg-white/15 hover:bg-white/25 text-white p-2.5 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5" data-text="${alarm.message}">
                                    <i class="fa-solid fa-ear-listen text-rksGold"></i> Dëgjo
                                </button>
                            </div>
                        </div>
                    `;
                    container.append(alertHtml);
                });
            } else {
                container.addClass('hidden').empty();
            }
        }
    });
}

// Run polling loop every 3 seconds
$(document).ready(function() {
    setInterval(pollEmergencies, 3000);
    pollEmergencies(); // initial call
});
</script>

<?php
include_once '../includes/footer.php';
?>
