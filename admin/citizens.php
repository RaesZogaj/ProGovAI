<?php
include_once '../config/db.php';
include_once '../includes/header.php';

// Access Control - Admin or Officer only
// if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'officer'])) {
//     header("Location: ../index.php");
//     exit;
// }

$success_msg = "";
$error_msg = "";

// 1. Handle New Citizen Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_citizen') {
    $personal_number = trim($_POST['personal_number']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $birth_date = $_POST['birth_date'];
    $gender = $_POST['gender'];
    
    // Optional fields
    $id_expiry_date = !empty($_POST['id_expiry_date']) ? $_POST['id_expiry_date'] : null;
    $business_name = !empty($_POST['business_name']) ? $_POST['business_name'] : null;
    $business_registration_date = !empty($_POST['business_registration_date']) ? $_POST['business_registration_date'] : null;
    
    // Hash password default to the personal number
    $password = password_hash($personal_number, PASSWORD_DEFAULT);

    if (strlen($personal_number) !== 10 || !is_numeric($personal_number)) {
        $error_msg = "Numri Personal duhet të ketë saktësisht 10 shifra.";
    } elseif (empty($full_name) || empty($phone) || empty($birth_date)) {
        $error_msg = "Të gjitha fushat kryesore duhet të plotësohen.";
    } elseif (date_diff(date_create($birth_date), date_create('now'))->y < 16) {
        $error_msg = "Qytetari duhet të jetë së paku 16 vjeç për të pasur llogari.";
    } else {
        if (empty($email)) {
            $email = $personal_number . '@prokosova.rks-gov.net';
        }
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO users (personal_number, email, password, full_name, phone, birth_date, gender, role, id_expiry_date, business_name, business_registration_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'citizen', ?, ?, ?)
            ");
            $stmt->execute([
                $personal_number, $email, $password, $full_name, $phone, $birth_date, $gender, 
                $id_expiry_date, $business_name, $business_registration_date
            ]);
            $new_parent_id = $pdo->lastInsertId();
            
            // Insert children if any
            if (isset($_POST['child_names'])) {
                $child_names = $_POST['child_names'] ?? [];
                $child_pnums = $_POST['child_pnums'] ?? [];
                $child_bdates = $_POST['child_bdates'] ?? [];
                $child_genders = $_POST['child_genders'] ?? [];
                
                for ($i = 0; $i < count($child_names); $i++) {
                    $c_name = trim($child_names[$i]);
                    $c_pnum = trim($child_pnums[$i]);
                    $c_bdate = $child_bdates[$i];
                    $c_gender = $child_genders[$i] ?? 'M';
                    
                    if (empty($c_name) || empty($c_pnum) || empty($c_bdate)) continue;
                    
                    $c_pass = password_hash($c_pnum, PASSWORD_DEFAULT);
                    $c_email = $c_pnum . '@prokosova.rks-gov.net';
                    $stmtIns = $pdo->prepare("
                        INSERT INTO users (personal_number, email, password, full_name, phone, birth_date, gender, role, parent_id)
                        VALUES (?, ?, ?, ?, '', ?, ?, 'citizen', ?)
                    ");
                    $stmtIns->execute([$c_pnum, $c_email, $c_pass, $c_name, $c_bdate, $c_gender, $new_parent_id]);
                }
            }
            
            // Insert pet/animal vaccination if optional fields are provided
            if (!empty($_POST['pet_vaccine_name']) && !empty($_POST['pet_vaccine_date'])) {
                $pet_vname = trim($_POST['pet_vaccine_name']);
                $pet_vdate = $_POST['pet_vaccine_date'];
                
                $next_due_date = date('Y-m-d', strtotime($pet_vdate . ' + 1 year'));
                $doc_name = 'Vaksinimi i Kafshëve';
                $add_info = "Lloji: {$pet_vname} | Kryer më: " . date('d.m.Y', strtotime($pet_vdate));
                $doc_number = 'PET-' . rand(1000, 9999);
                
                $stmtPet = $pdo->prepare("
                    INSERT INTO user_documents (user_id, document_type, document_name, document_number, expiry_date, status, additional_info)
                    VALUES (?, 'vaksinim_kafshve', ?, ?, ?, 'Active', ?)
                ");
                $stmtPet->execute([$new_parent_id, $doc_name, $doc_number, $next_due_date, $add_info]);
            }
            
            $pdo->commit();
            $success_msg = "Qytetari {$full_name} u regjistrua me sukses! Fjalëkalimi i paracaktuar: {$personal_number}";
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $error_msg = "Gabim: Numri Personal ose Email-i tashmë ekziston në sistem.";
            } else {
                $error_msg = "Gabim gjatë regjistrimit: " . $e->getMessage();
            }
        }
    }
}

// 1.5 Handle Edit Citizen Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_citizen') {
    $citizen_id = intval($_POST['citizen_id']);
    $personal_number = trim($_POST['personal_number']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $birth_date = $_POST['birth_date'];
    $gender = $_POST['gender'];
    
    // Optional fields
    $id_expiry_date = !empty($_POST['id_expiry_date']) ? $_POST['id_expiry_date'] : null;
    $business_name = !empty($_POST['business_name']) ? $_POST['business_name'] : null;
    $business_registration_date = !empty($_POST['business_registration_date']) ? $_POST['business_registration_date'] : null;

    if (strlen($personal_number) !== 10 || !is_numeric($personal_number)) {
        $error_msg = "Numri Personal duhet të ketë saktësisht 10 shifra.";
    } elseif (empty($full_name) || empty($phone) || empty($birth_date)) {
        $error_msg = "Të gjitha fushat kryesore duhet të plotësohen.";
    } else {
        if (empty($email)) {
            $email = $personal_number . '@prokosova.rks-gov.net';
        }
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                UPDATE users 
                SET personal_number = ?, email = ?, full_name = ?, phone = ?, birth_date = ?, gender = ?, id_expiry_date = ?, business_name = ?, business_registration_date = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $personal_number, $email, $full_name, $phone, $birth_date, $gender, 
                $id_expiry_date, $business_name, $business_registration_date, $citizen_id
            ]);
            
            // Handle children updates
            if (isset($_POST['child_names'])) {
                $child_ids = $_POST['child_ids'] ?? [];
                $child_names = $_POST['child_names'] ?? [];
                $child_pnums = $_POST['child_pnums'] ?? [];
                $child_bdates = $_POST['child_bdates'] ?? [];
                $child_genders = $_POST['child_genders'] ?? [];
                
                // Fetch current children in DB
                $stmtCurr = $pdo->prepare("SELECT id FROM users WHERE parent_id = ?");
                $stmtCurr->execute([$citizen_id]);
                $db_child_ids = $stmtCurr->fetchAll(PDO::FETCH_COLUMN);
                
                // Diff to delete
                $keep_ids = array_filter(array_map('intval', $child_ids));
                $to_delete = array_diff($db_child_ids, $keep_ids);
                if (!empty($to_delete)) {
                    $del_placeholders = implode(',', array_fill(0, count($to_delete), '?'));
                    $stmtDel = $pdo->prepare("UPDATE users SET parent_id = NULL WHERE id IN ($del_placeholders)");
                    $stmtDel->execute($to_delete);
                }
                
                // Add / update
                for ($i = 0; $i < count($child_names); $i++) {
                    $c_name = trim($child_names[$i]);
                    $c_pnum = trim($child_pnums[$i]);
                    $c_bdate = $child_bdates[$i];
                    $c_gender = $child_genders[$i] ?? 'M';
                    
                    if (empty($c_name) || empty($c_pnum) || empty($c_bdate)) continue;
                    
                    $c_id = isset($child_ids[$i]) ? intval($child_ids[$i]) : 0;
                    if ($c_id > 0 && in_array($c_id, $db_child_ids)) {
                        // Update child
                        $stmtUp = $pdo->prepare("
                            UPDATE users 
                            SET full_name = ?, personal_number = ?, birth_date = ?, gender = ?
                            WHERE id = ?
                        ");
                        $stmtUp->execute([$c_name, $c_pnum, $c_bdate, $c_gender, $c_id]);
                    } else {
                        // Check if child already exists
                        $stmtEx = $pdo->prepare("SELECT id FROM users WHERE personal_number = ?");
                        $stmtEx->execute([$c_pnum]);
                        $ex_c = $stmtEx->fetch();
                        if ($ex_c) {
                            $stmtLink = $pdo->prepare("UPDATE users SET parent_id = ? WHERE id = ?");
                            $stmtLink->execute([$citizen_id, $ex_c['id']]);
                        } else {
                            $c_pass = password_hash($c_pnum, PASSWORD_DEFAULT);
                            $c_email = $c_pnum . '@prokosova.rks-gov.net';
                            $stmtIns = $pdo->prepare("
                                INSERT INTO users (personal_number, email, password, full_name, phone, birth_date, gender, role, parent_id)
                                VALUES (?, ?, ?, ?, '', ?, ?, 'citizen', ?)
                            ");
                            $stmtIns->execute([$c_pnum, $c_email, $c_pass, $c_name, $c_bdate, $c_gender, $citizen_id]);
                        }
                    }
                }
            } else {
                // Remove all children
                $stmtDelAll = $pdo->prepare("UPDATE users SET parent_id = NULL WHERE parent_id = ?");
                $stmtDelAll->execute([$citizen_id]);
            }
            
            // Handle pet/animal updates/additions
            if (!empty($_POST['pet_vaccine_name']) && !empty($_POST['pet_vaccine_date'])) {
                $pet_vname = trim($_POST['pet_vaccine_name']);
                $pet_vdate = $_POST['pet_vaccine_date'];
                
                $next_due_date = date('Y-m-d', strtotime($pet_vdate . ' + 1 year'));
                $doc_name = 'Vaksinimi i Kafshëve';
                $add_info = "Lloji: {$pet_vname} | Kryer më: " . date('d.m.Y', strtotime($pet_vdate));
                
                // Check if already has a pet vaccine
                $stmtPetCheck = $pdo->prepare("SELECT id FROM user_documents WHERE user_id = ? AND document_type = 'vaksinim_kafshve'");
                $stmtPetCheck->execute([$citizen_id]);
                $existing_pet = $stmtPetCheck->fetch();
                
                if ($existing_pet) {
                    $stmtPetUp = $pdo->prepare("
                        UPDATE user_documents 
                        SET expiry_date = ?, status = 'Active', additional_info = ?
                        WHERE id = ?
                    ");
                    $stmtPetUp->execute([$next_due_date, $add_info, $existing_pet['id']]);
                } else {
                    $doc_number = 'PET-' . rand(1000, 9999);
                    $stmtPet = $pdo->prepare("
                        INSERT INTO user_documents (user_id, document_type, document_name, document_number, expiry_date, status, additional_info)
                        VALUES (?, 'vaksinim_kafshve', ?, ?, ?, 'Active', ?)
                    ");
                    $stmtPet->execute([$citizen_id, $doc_name, $doc_number, $next_due_date, $add_info]);
                }
            }
            
            $pdo->commit();
            $success_msg = "Të dhënat e qytetarit u përditësuan me sukses!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error_msg = "Gabim gjatë përditësimit: " . $e->getMessage();
        }
    }
}

// 2. Handle Manual Event Triggering
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'manual_trigger') {
    $citizen_user_id = intval($_POST['citizen_user_id']);
    $event_id = intval($_POST['event_id']);
    
    if ($citizen_user_id && $event_id) {
        try {
            // Check if citizen already has this event active
            $stmtCheck = $pdo->prepare("SELECT id FROM citizen_events WHERE user_id = ? AND event_id = ? AND status != 'completed'");
            $stmtCheck->execute([$citizen_user_id, $event_id]);
            if ($stmtCheck->fetch()) {
                $error_msg = "Ky qytetar tashmë e ka këtë ngjarje të aktivizuar.";
            } else {
                // Fetch event details to scheduled date
                $stmtEv = $pdo->prepare("SELECT title, trigger_type FROM life_events WHERE id = ?");
                $stmtEv->execute([$event_id]);
                $evDetails = $stmtEv->fetch();

                // Fetch user details
                $stmtUsr = $pdo->prepare("SELECT full_name, email, phone, birth_date, id_expiry_date, business_registration_date FROM users WHERE id = ?");
                $stmtUsr->execute([$citizen_user_id]);
                $usrDetails = $stmtUsr->fetch();

                $scheduled_date = date('Y-m-d'); // Default to today
                if ($evDetails['trigger_type'] === 'age') {
                    // birthday logic
                    $scheduled_date = date('Y-m-d', strtotime($usrDetails['birth_date'] . ' + 18 years'));
                } elseif ($evDetails['trigger_type'] === 'expiry') {
                    $scheduled_date = $usrDetails['id_expiry_date'] ?? date('Y-m-d');
                }

                // Call triggering logic manually
                $stmtInsertEv = $pdo->prepare("
                    INSERT INTO citizen_events (user_id, event_id, status, scheduled_date, triggered_at)
                    VALUES (?, ?, 'in_progress', ?, NOW())
                ");
                $stmtInsertEv->execute([$citizen_user_id, $event_id, $scheduled_date]);
                $citizen_event_id = $pdo->lastInsertId();

                // Insert Steps
                $stmtSteps = $pdo->prepare("SELECT id FROM action_steps WHERE event_id = ? ORDER BY step_order ASC");
                $stmtSteps->execute([$event_id]);
                $steps = $stmtSteps->fetchAll();
                
                foreach ($steps as $st) {
                    $stmtInsertStep = $pdo->prepare("INSERT INTO citizen_steps (citizen_event_id, step_id, status) VALUES (?, ?, 'pending')");
                    $stmtInsertStep->execute([$citizen_event_id, $st['id']]);
                }

                // Add Notifications
                $notif_title = "Njoftim Proaktiv (Manual): " . $evDetails['title'];
                $notif_message = "I/E nderuar {$usrDetails['full_name']},\n\nNjë zyrtar ka hapur manualisht procedurën proaktive për: \"{$evDetails['title']}\".\n\nJu lutem shikoni udhëzuesin në dashboard.";
                
                $stmtNot = $pdo->prepare("
                    INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status)
                    VALUES (?, ?, ?, ?, 'system', 'sent')
                ");
                $stmtNot->execute([$citizen_user_id, $citizen_event_id, $notif_title, $notif_message]);

                // Log SMS
                $stmtSms = $pdo->prepare("
                    INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status)
                    VALUES (?, ?, 'SMS Alert', ?, 'sms', 'sent')
                ");
                $stmtSms->execute([$citizen_user_id, $citizen_event_id, "e-Kosova Proaktive: Zyrtari ka aktivizuar procedurat për \"{$evDetails['title']}\"."]);

                // Log and send Email
                $email_title = "e-Kosova Proaktive: " . $evDetails['title'];
                $stmtEmail = $pdo->prepare("
                    INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status)
                    VALUES (?, ?, ?, ?, 'email', 'sent')
                ");
                $stmtEmail->execute([$citizen_user_id, $citizen_event_id, $email_title, $notif_message]);

                // Send actual HTML email if email is set
                if (!empty($usrDetails['email'])) {
                    include_once '../config/email.php';
                    
                    $htmlMessage = "
                    <html>
                    <body style='font-family: Arial, sans-serif; color: #1e293b; background-color: #f8fafc; padding: 20px;'>
                      <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);'>
                        <div style='background: #0B2545; color: #ffffff; padding: 20px; border-bottom: 4px solid #FFC72C;'>
                          <h2 style='margin: 0; font-size: 20px;'>Qeveria e Kosovës - Portal Proaktiv</h2>
                        </div>
                        <div style='padding: 24px; line-height: 1.6;'>
                          <h3 style='color: #0B2545; margin-top: 0;'>" . htmlspecialchars($evDetails['title']) . "</h3>
                          <p>I/E nderuar " . htmlspecialchars($usrDetails['full_name']) . ",</p>
                          <p style='white-space: pre-line;'>" . htmlspecialchars($notif_message) . "</p>
                          <hr style='border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;'>
                          <p style='font-size: 11px; color: #64748b;'>Kjo është një adresë e automatizuar shtetërore. Ju lutemi mos u përgjigjni drejtpërdrejt në këtë email.</p>
                        </div>
                      </div>
                    </body>
                    </html>";
                    
                    sendEmail($usrDetails['email'], $email_title, $htmlMessage);
                }

                $success_msg = "Ngjarja \"{$evDetails['title']}\" u aktivizua manualisht për qytetarin {$usrDetails['full_name']}.";
            }
        } catch (PDOException $e) {
            $error_msg = "Gabim gjatë aktivizimit manual: " . $e->getMessage();
        }
    }
}

// 3. Search and Fetch Citizens
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if (!empty($search)) {
    $stmtCits = $pdo->prepare("
        SELECT * FROM users 
        WHERE role = 'citizen' 
          AND (full_name LIKE ? OR personal_number LIKE ? OR email LIKE ?)
        ORDER BY created_at DESC
    ");
    $stmtCits->execute(["%$search%", "%$search%", "%$search%"]);
} else {
    $stmtCits = $pdo->query("SELECT * FROM users WHERE role = 'citizen' ORDER BY created_at DESC");
}
$citizens = $stmtCits->fetchAll();

// Fetch all children associated with citizens to display and pass to edit modal
$citizen_ids = array_column($citizens, 'id');
$all_children = [];
$user_pets = [];

if (!empty($citizen_ids)) {
    $placeholders = implode(',', array_fill(0, count($citizen_ids), '?'));
    
    // Children
    $stmtC = $pdo->prepare("SELECT * FROM users WHERE parent_id IN ($placeholders) AND role = 'citizen'");
    $stmtC->execute($citizen_ids);
    while ($child = $stmtC->fetch()) {
        $all_children[$child['parent_id']][] = $child;
    }
    
    // Pets
    $stmtPetVal = $pdo->prepare("SELECT * FROM user_documents WHERE user_id IN ($placeholders) AND document_type = 'vaksinim_kafshve'");
    $stmtPetVal->execute($citizen_ids);
    while ($pet = $stmtPetVal->fetch()) {
        $info = $pet['additional_info'] ?? '';
        $pet_type = '';
        if (preg_match('/Lloji:\s*([^|]+)/', $info, $matches)) {
            $pet_type = trim($matches[1]);
        }
        $user_pets[$pet['user_id']] = [
            'name' => $pet_type,
            'date' => date('Y-m-d', strtotime($pet['expiry_date'] . ' - 1 year'))
        ];
    }
}

// Fetch defined life events for manual triggering dropdowns
$stmtEvents = $pdo->query("SELECT id, title FROM life_events WHERE status = 'active'");
$life_events = $stmtEvents->fetchAll();
?>

    <!-- Sidebar -->
    <?php include_once '../includes/admin-sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-grow p-6 md:p-8 space-y-6">

        <!-- Top Header section -->
        <div class="flex justify-between items-center flex-wrap gap-4 border-b border-slate-200 pb-4">
            <div>
                <h2 class="text-2xl md:text-3xl font-extrabold text-rksBlue">Menaxhimi i Qytetarëve</h2>
                <p class="text-xs text-slate-500 mt-1">Regjistrimi i qytetarëve, rregullimi i profilit dhe trigerimi manual i ngjarjeve.</p>
            </div>
            <button id="toggleFormBtn" class="bg-rksBlue hover:bg-rksBlueDark text-white font-bold text-xs py-2 px-4 rounded-lg shadow transition flex items-center gap-1">
                <i class="fa-solid fa-user-plus"></i> Regjistro Qytetar të Ri
            </button>
        </div>

        <?php if (!empty($success_msg)): ?>
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-200 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check"></i>
                <span><?php echo $success_msg; ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="bg-red-50 text-red-700 p-4 rounded-xl border border-red-200 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?php echo $error_msg; ?></span>
            </div>
        <?php endif; ?>

        <!-- Add New Citizen Form Card (Collapsible) -->
        <div id="addCitizenFormCard" class="bg-white rounded-2xl shadow-md border border-slate-100 p-6 space-y-4 hidden">
            <div class="flex justify-between items-center">
                <h3 class="font-bold text-rksBlue text-lg flex items-center gap-2">
                    <i class="fa-solid fa-user-plus text-rksGold"></i>
                    <span>Shto Qytetar të Ri në Regjistër</span>
                </h3>
                <span class="text-xs text-slate-400 font-medium">Plotësoni të dhënat zyrtare</span>
            </div>

            <!-- PRESETS FOR TESTING (EXCELLENT FEATURE) -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Fast Presets për Testim (Plotëson datat automatikisht):</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="setPreset('turning18')" class="bg-white hover:bg-slate-100 text-rksBlue border border-slate-300 text-[10px] font-bold py-1.5 px-3 rounded shadow-sm transition">
                        Gati për 18 Vjet (Lindur para 18 vjet minus 25 ditë)
                    </button>
                    <button type="button" onclick="setPreset('idExpiry')" class="bg-white hover:bg-slate-100 text-rksBlue border border-slate-300 text-[10px] font-bold py-1.5 px-3 rounded shadow-sm transition">
                        Letërnjoftimi Skadon Pas 20 Ditëve
                    </button>
                    <button type="button" onclick="setPreset('newBusiness')" class="bg-white hover:bg-slate-100 text-rksBlue border border-slate-300 text-[10px] font-bold py-1.5 px-3 rounded shadow-sm transition">
                        Regjistrim Biznesi i Ri (Sot)
                    </button>
                    <button type="button" onclick="setPreset('retirement')" class="bg-white hover:bg-slate-100 text-rksBlue border border-slate-300 text-[10px] font-bold py-1.5 px-3 rounded shadow-sm transition">
                        Pensionimi pas 15 Ditëve (Së shpejti 65 vjeç)
                    </button>
                </div>
            </div>

            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="add_citizen">
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Numri Personal (10 shifra)*</label>
                        <input type="text" id="form_personal_number" name="personal_number" required maxlength="10" placeholder="p.sh. 1234567894" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>
                    
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Emri dhe Mbiemri i Plotë*</label>
                        <input type="text" id="form_full_name" name="full_name" required placeholder="p.sh. Luan Berisha" class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Gjinia*</label>
                        <select name="gender" required class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                            <option value="M">Mashkull</option>
                            <option value="F">Femër</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Adresa e Email-it (Opsionale)</label>
                        <input type="email" id="form_email" name="email" placeholder="luan.berisha@example.com" class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Numri i Telefonit*</label>
                        <input type="text" id="form_phone" name="phone" required placeholder="+38344555888" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Data e Lindjes*</label>
                        <input type="date" id="form_birth_date" name="birth_date" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Skadimi i Letërnjoftimit</label>
                        <input type="date" id="form_id_expiry" name="id_expiry_date" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Emri i Biznesit (nëse ka)</label>
                        <input type="text" id="form_business_name" name="business_name" placeholder="p.sh. Luan Tech Sh.P.K." class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Regjistrimi i Biznesit (Data)</label>
                        <input type="date" id="form_business_date" name="business_registration_date" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>
                </div>

                <!-- Pet Vaccination Section (Optional) -->
                <div class="border-t border-slate-100 pt-4 space-y-3">
                    <h4 class="text-xs font-extrabold text-rksBlue uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-paw text-rksGold"></i>
                        <span>Vaksinimi i Kafshës (Opsionale)</span>
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Lloji i Vaksinës së Kafshës</label>
                            <select name="pet_vaccine_name" class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                                <option value="">-- Nuk ka --</option>
                                <option value="Tërbimi (Rabies Vaccine)">Tërbimi (Rabies Vaccine)</option>
                                <option value="Parvovirus & DHPPI">Parvovirus & DHPPI</option>
                                <option value="Lymi (Lyme Disease)">Lymi (Lyme Disease)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Data e Vaksinimit të Kafshës</label>
                            <input type="date" name="pet_vaccine_date" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                        </div>
                    </div>
                </div>

                <!-- Children Section (Optional) -->
                <div class="border-t border-slate-100 pt-4 space-y-3">
                    <div class="flex justify-between items-center">
                        <h4 class="text-xs font-extrabold text-rksBlue uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fa-solid fa-child text-rksGold"></i>
                            <span>Regjistro Fëmijët (Opsionale)</span>
                        </h4>
                        <button type="button" onclick="addChildRow('childrenContainer')" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[10px] py-1 px-3 rounded-lg border border-indigo-200 transition flex items-center gap-1">
                            <i class="fa-solid fa-plus"></i> Shto Fëmijë
                        </button>
                    </div>
                    <div id="childrenContainer" class="space-y-3">
                        <!-- Dynamic Child Rows -->
                    </div>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="submit" class="bg-rksBlue hover:bg-rksBlueDark text-white font-bold text-xs py-2 px-5 rounded-lg shadow transition">
                        Regjistro Qytetarin
                    </button>
                    <button type="button" id="cancelFormBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs py-2 px-5 rounded-lg transition">
                        Anulo
                    </button>
                </div>
            </form>
        </div>

        <!-- Search Bar and List Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
            
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                <h3 class="font-bold text-rksBlue text-lg">Regjistri i Qytetarëve</h3>
                <!-- Search Form -->
                <form method="GET" action="" class="w-full sm:w-72 relative">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Kërko me Emër, ID ose Email..." class="w-full border border-slate-200 rounded-lg pl-3 pr-9 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-rksBlue">
                    <button type="submit" class="absolute right-2 top-2 text-slate-400 hover:text-rksBlue">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </button>
                </form>
            </div>

            <!-- Citizens table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                            <th class="py-3 px-4">Qytetari</th>
                            <th class="py-3 px-4">Numri Personal</th>
                            <th class="py-3 px-4">Kontaktet</th>
                            <th class="py-3 px-4">Data Lindjes</th>
                            <th class="py-3 px-4">Skadimi ID</th>
                            <th class="py-3 px-4">Biznesi</th>
                            <th class="py-3 px-4 text-center">Trigger Manual</th>
                            <th class="py-3 px-4 text-center">Aksionet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($citizens)): ?>
                            <tr>
                                <td colspan="8" class="py-6 text-center text-slate-400 italic">Nuk u gjet asnjë qytetar.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($citizens as $c): ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-4 font-bold text-slate-800"><?php echo htmlspecialchars($c['full_name']); ?></td>
                                    <td class="py-3 px-4 font-sans font-semibold"><?php echo htmlspecialchars($c['personal_number']); ?></td>
                                    <td class="py-3 px-4 space-y-0.5">
                                        <p class="font-sans"><?php echo htmlspecialchars($c['email']); ?></p>
                                        <p class="text-slate-400 font-sans"><?php echo htmlspecialchars($c['phone']); ?></p>
                                    </td>
                                    <td class="py-3 px-4 font-sans"><?php echo formatDateAl($c['birth_date']); ?></td>
                                    <td class="py-3 px-4 font-sans"><?php echo formatDateAl($c['id_expiry_date']); ?></td>
                                    <td class="py-3 px-4">
                                        <?php if (!empty($c['business_name'])): ?>
                                            <span class="font-bold text-slate-700 text-[11px] block"><?php echo htmlspecialchars($c['business_name']); ?></span>
                                            <span class="text-[9px] font-sans text-slate-400"><?php echo formatDateAl($c['business_registration_date']); ?></span>
                                        <?php else: ?>
                                            <span class="text-slate-400 italic">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <!-- Manual Trigger Select & Form -->
                                        <form method="POST" action="" class="flex gap-1.5 items-center justify-center">
                                            <input type="hidden" name="action" value="manual_trigger">
                                            <input type="hidden" name="citizen_user_id" value="<?php echo $c['id']; ?>">
                                            <select name="event_id" required class="border border-slate-200 rounded p-1 text-[10px]">
                                                <?php foreach ($life_events as $ev): ?>
                                                    <option value="<?php echo $ev['id']; ?>"><?php echo htmlspecialchars($ev['title']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="bg-rksGold hover:bg-rksGoldHover text-rksBlue font-bold py-1 px-2.5 rounded text-[10px] shadow-sm transition flex items-center gap-1">
                                                <i class="fa-solid fa-bolt text-[9px]"></i> Nis
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button type="button" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($c)); ?>)" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold py-1 px-3 rounded-lg text-[10px] shadow-sm transition flex items-center gap-1 mx-auto">
                                            <i class="fa-solid fa-pen-to-square"></i> Edito
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

<!-- Helper script to trigger collapsible forms & dates presets -->
<script>
$(document).ready(function() {
    
    // Toggle Registration Form
    $('#toggleFormBtn, #cancelFormBtn').on('click', function() {
        $('#addCitizenFormCard').slideToggle(300);
    });

});

/**
 * Calculates dates dynamically for testing purposes
 */
function setPreset(type) {
    const today = new Date();
    
    // Default mock names
    const randomSuffix = Math.floor(100 + Math.random() * 900);
    $('#form_personal_number').val('1234567' + randomSuffix);
    
    // Reset specific fields
    $('#form_id_expiry').val('');
    $('#form_business_name').val('');
    $('#form_business_date').val('');

    if (type === 'turning18') {
        $('#form_full_name').val('Liridon Testi');
        // Birthday is 18 years ago minus 25 days (will turn 18 in 25 days)
        const birthDate = new Date();
        birthDate.setFullYear(today.getFullYear() - 18);
        birthDate.setDate(today.getDate() + 25);
        $('#form_birth_date').val(birthDate.toISOString().split('T')[0]);
        
        // Expiry in future
        const expiryDate = new Date();
        expiryDate.setFullYear(today.getFullYear() + 5);
        $('#form_id_expiry').val(expiryDate.toISOString().split('T')[0]);
        
        $('#form_email').val('liridon.testi' + randomSuffix + '@gmail.com');
        $('#form_phone').val('+38345777' + randomSuffix);
        speakText("U plotësua formulari për testuesin që mbush 18 vjet pas 25 ditësh.");
    } 
    else if (type === 'idExpiry') {
        $('#form_full_name').val('Valbona Skadimi');
        // Birthday age 25
        const birthDate = new Date();
        birthDate.setFullYear(today.getFullYear() - 25);
        $('#form_birth_date').val(birthDate.toISOString().split('T')[0]);
        
        // Expiry in 20 days (inside the 30-day alert threshold)
        const expiryDate = new Date();
        expiryDate.setDate(today.getDate() + 20);
        $('#form_id_expiry').val(expiryDate.toISOString().split('T')[0]);
        
        $('#form_email').val('valbona.skadimi' + randomSuffix + '@gmail.com');
        $('#form_phone').val('+38349888' + randomSuffix);
        speakText("U plotësua formulari për testuesin me letërnjoftim që skadon pas 20 ditësh.");
    } 
    else if (type === 'newBusiness') {
        $('#form_full_name').val('Arbër Biznesi');
        // Birthday age 30
        const birthDate = new Date();
        birthDate.setFullYear(today.getFullYear() - 30);
        $('#form_birth_date').val(birthDate.toISOString().split('T')[0]);
        
        // Expiry in 10 years
        const expiryDate = new Date();
        expiryDate.setFullYear(today.getFullYear() + 10);
        $('#form_id_expiry').val(expiryDate.toISOString().split('T')[0]);
        
        // Business registered today
        $('#form_business_name').val('Test Biznes Sh.P.K.');
        $('#form_business_date').val(today.toISOString().split('T')[0]);
        
        $('#form_email').val('arber.biznesi' + randomSuffix + '@outlook.com');
        $('#form_phone').val('+38344111' + randomSuffix);
        speakText("U plotësua formulari për biznesin e ri të regjistruar sot.");
    } 
    else if (type === 'retirement') {
        $('#form_full_name').val('Bajram Pensioni');
        // Birthday is 65 years ago minus 15 days (will turn 65 in 15 days)
        const birthDate = new Date();
        birthDate.setFullYear(today.getFullYear() - 65);
        birthDate.setDate(today.getDate() + 15);
    }
}

// Dynamic data serialized for edit forms
echo "<script>
    const userChildrenData = " . json_encode($all_children) . ";
    const userPetsData = " . json_encode($user_pets) . ";
</script>";
?>

<!-- Edit Citizen Modal -->
<div id="editCitizenModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-100 w-full max-w-3xl overflow-hidden transform scale-95 transition-transform duration-300 max-h-[90vh] flex flex-col">
        <!-- Header -->
        <div class="bg-rksBlue text-white p-5 flex justify-between items-center shrink-0">
            <h3 class="font-extrabold text-sm flex items-center gap-2">
                <i class="fa-solid fa-user-pen text-rksGold"></i>
                <span>Përditëso të Dhënat e Qytetarit</span>
            </h3>
            <button type="button" onclick="closeEditModal()" class="text-white/80 hover:text-white text-base font-bold transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <!-- Form -->
        <form method="POST" action="" class="flex-grow overflow-y-auto p-6 space-y-5">
            <input type="hidden" name="action" value="edit_citizen">
            <input type="hidden" id="edit_citizen_id" name="citizen_id">
            
            <!-- Basic Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Numri Personal (10 shifra)*</label>
                    <input type="text" id="edit_personal_number" name="personal_number" required maxlength="10" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold font-sans">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Emri dhe Mbiemri i Plotë*</label>
                    <input type="text" id="edit_full_name" name="full_name" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Gjinia*</label>
                    <select id="edit_gender" name="gender" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold">
                        <option value="M">Mashkull</option>
                        <option value="F">Femër</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Adresa e Email-it (Opsionale)</label>
                    <input type="email" id="edit_email" name="email" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Numri i Telefonit*</label>
                    <input type="text" id="edit_phone" name="phone" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold font-sans">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Data e Lindjes*</label>
                    <input type="date" id="edit_birth_date" name="birth_date" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold font-sans">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Skadimi i Letërnjoftimit</label>
                    <input type="date" id="edit_id_expiry" name="id_expiry_date" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold font-sans">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Emri i Biznesit (nëse ka)</label>
                    <input type="text" id="edit_business_name" name="business_name" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Regjistrimi i Biznesit (Data)</label>
                    <input type="date" id="edit_business_date" name="business_registration_date" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold font-sans">
                </div>
            </div>

            <!-- Pet Section (Optional) -->
            <div class="border-t border-slate-100 pt-4 space-y-3">
                <h4 class="text-xs font-extrabold text-rksBlue uppercase tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-paw text-rksGold"></i>
                    <span>Vaksinimi i Kafshës (Opsionale)</span>
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Lloji i Vaksinës së Kafshës</label>
                        <select id="edit_pet_vaccine_name" name="pet_vaccine_name" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold">
                            <option value="">-- Nuk ka --</option>
                            <option value="Tërbimi (Rabies Vaccine)">Tërbimi (Rabies Vaccine)</option>
                            <option value="Parvovirus & DHPPI">Parvovirus & DHPPI</option>
                            <option value="Lymi (Lyme Disease)">Lymi (Lyme Disease)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-extrabold text-slate-500 uppercase mb-1">Data e Vaksinimit të Kafshës</label>
                        <input type="date" id="edit_pet_vaccine_date" name="pet_vaccine_date" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-semibold font-sans font-sans">
                    </div>
                </div>
            </div>

            <!-- Children Section (Optional) -->
            <div class="border-t border-slate-100 pt-4 space-y-3">
                <div class="flex justify-between items-center">
                    <h4 class="text-xs font-extrabold text-rksBlue uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-child text-rksGold"></i>
                        <span>Fëmijët e Regjistruar (Opsionale)</span>
                    </h4>
                    <button type="button" onclick="addChildRow('editChildrenContainer')" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[10px] py-1 px-3 rounded-lg border border-indigo-200 transition flex items-center gap-1">
                        <i class="fa-solid fa-plus"></i> Shto Fëmijë
                    </button>
                </div>
                <div id="editChildrenContainer" class="space-y-3">
                    <!-- Dynamic Child Rows -->
                </div>
            </div>
            
            <!-- Actions -->
            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2 shrink-0">
                <button type="button" onclick="closeEditModal()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold text-xs py-2 px-5 rounded-lg transition">
                    Anulo
                </button>
                <button type="submit" class="bg-rksBlue hover:bg-rksBlueDark text-white font-extrabold text-xs py-2 px-5 rounded-lg shadow transition">
                    Ruaj Ndryshimet
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function addChildRow(containerId, childData = null) {
    const container = document.getElementById(containerId);
    const rowId = 'child_row_' + Math.random().toString(36).substr(2, 9);
    
    const idVal = childData ? childData.id : '';
    const nameVal = childData ? childData.full_name : '';
    const pnumVal = childData ? childData.personal_number : '';
    const bdateVal = childData ? childData.birth_date : '';
    const genderVal = childData ? childData.gender : 'M';
    
    const html = `
        <div id="${rowId}" class="flex flex-col md:flex-row gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200 items-end relative">
            <input type="hidden" name="child_ids[]" value="${idVal}">
            <div class="flex-grow grid grid-cols-1 md:grid-cols-4 gap-2 w-full">
                <div>
                    <label class="block text-[9px] font-bold text-slate-500 uppercase">Emri Mbiemri i Fëmijës</label>
                    <input type="text" name="child_names[]" required value="${nameVal}" placeholder="p.sh. Blerta Rexhepi" class="w-full border border-slate-200 rounded-lg p-1.5 text-xs bg-white font-semibold">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-500 uppercase">Numri Personal (10 shifra)</label>
                    <input type="text" name="child_pnums[]" required maxlength="10" value="${pnumVal}" placeholder="p.sh. 1234567895" class="w-full border border-slate-200 rounded-lg p-1.5 text-xs bg-white font-sans font-semibold">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-500 uppercase">Data e Lindjes</label>
                    <input type="date" name="child_bdates[]" required value="${bdateVal}" class="w-full border border-slate-200 rounded-lg p-1.5 text-xs bg-white font-sans font-semibold">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-500 uppercase">Gjinia</label>
                    <select name="child_genders[]" class="w-full border border-slate-200 rounded-lg p-1.5 text-xs bg-white font-semibold">
                        <option value="M" ${genderVal === 'M' ? 'selected' : ''}>Mashkull</option>
                        <option value="F" ${genderVal === 'F' ? 'selected' : ''}>Femër</option>
                    </select>
                </div>
            </div>
            <button type="button" onclick="removeChildRow('${rowId}')" class="bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs p-2 rounded-lg border border-red-200 transition shrink-0 h-9 flex items-center justify-center" title="Fshij fëmijën">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
}

function removeChildRow(rowId) {
    const row = document.getElementById(rowId);
    if (row) {
        row.remove();
    }
}

function openEditModal(citizen) {
    $('#edit_citizen_id').val(citizen.id);
    $('#edit_personal_number').val(citizen.personal_number);
    $('#edit_full_name').val(citizen.full_name);
    $('#edit_gender').val(citizen.gender);
    $('#edit_email').val(citizen.email);
    $('#edit_phone').val(citizen.phone);
    $('#edit_birth_date').val(citizen.birth_date);
    $('#edit_id_expiry').val(citizen.id_expiry_date || '');
    $('#edit_business_name').val(citizen.business_name || '');
    $('#edit_business_date').val(citizen.business_registration_date || '');
    
    // Clear and populate children
    const container = document.getElementById('editChildrenContainer');
    container.innerHTML = '';
    const children = userChildrenData[citizen.id] || [];
    children.forEach(child => {
        addChildRow('editChildrenContainer', child);
    });
    
    // Populate pet
    const pet = userPetsData[citizen.id];
    if (pet) {
        $('#edit_pet_vaccine_name').val(pet.name);
        $('#edit_pet_vaccine_date').val(pet.date);
    } else {
        $('#edit_pet_vaccine_name').val('');
        $('#edit_pet_vaccine_date').val('');
    }
    
    // Show Modal with transition
    const modal = document.getElementById('editCitizenModal');
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.classList.remove('opacity-0');
        modal.querySelector('.bg-white').classList.remove('scale-95');
    }, 10);
}

function closeEditModal() {
    const modal = document.getElementById('editCitizenModal');
    modal.classList.add('opacity-0');
    modal.querySelector('.bg-white').classList.add('scale-95');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}
</script>

<?php
include_once '../includes/footer.php';
?>
