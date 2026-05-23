<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once '../config/db.php';
include_once '../config/email.php';

// Access Control
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'officer'])) {
    header("Location: ../login.php");
    exit;
}

include_once '../includes/header.php';

// Ensure table exists on the fly
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `emergencies` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `type` VARCHAR(50) NOT NULL, -- 'earthquake', 'storm', 'rain'
            `magnitude` DECIMAL(3,1) NULL,
            `municipality` VARCHAR(100) NOT NULL, -- 'All', 'Prishtinë', 'Prizren', etc.
            `message` TEXT NOT NULL,
            `countdown_seconds` INT DEFAULT 30,
            `status` VARCHAR(20) DEFAULT 'active', -- 'active', 'archived'
            `started_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `expires_at` TIMESTAMP NULL
        ) ENGINE=InnoDB;
    ");
} catch (PDOException $e) {
    $error_msg = "Gabim në strukturën e databazës: " . $e->getMessage();
}

$success_msg = "";
$error_msg = "";

// 1. Handle Trigger Emergency Post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'trigger_emergency') {
        $type = $_POST['type'];
        $municipality = $_POST['municipality'];
        $message = trim($_POST['message']);
        $magnitude = !empty($_POST['magnitude']) ? floatval($_POST['magnitude']) : null;
        $countdown_seconds = !empty($_POST['countdown_seconds']) ? intval($_POST['countdown_seconds']) : 30;
        
        if (empty($message)) {
            $error_msg = "Mesazhi i njoftimit emergjent është i obligueshëm.";
        } else {
            try {
                // Insert into emergencies
                $stmt = $pdo->prepare("
                    INSERT INTO emergencies (type, magnitude, municipality, message, countdown_seconds, status, started_at)
                    VALUES (?, ?, ?, ?, ?, 'active', NOW())
                ");
                $stmt->execute([$type, $magnitude, $municipality, $message, $countdown_seconds]);
                
                // Alert citizens via notifications
                // Fetch target citizens based on municipality
                if ($municipality === 'All') {
                    $stmtCits = $pdo->prepare("SELECT id, email, phone, full_name FROM users WHERE role = 'citizen'");
                    $stmtCits->execute();
                } else {
                    $stmtCits = $pdo->prepare("SELECT id, email, phone, full_name FROM users WHERE role = 'citizen' AND municipality = ?");
                    $stmtCits->execute([$municipality]);
                }
                $citizens = $stmtCits->fetchAll();
                
                $title = "";
                if ($type === 'earthquake') {
                    $title = "ALARM: TËRMET NË KOSOVË - RUANI QETËSINË";
                } elseif ($type === 'storm') {
                    $title = "RREZIK: STUHI E FORTË NË KOMUNËN " . strtoupper($municipality);
                } else {
                    $title = "NJOFTIM: PARASHIKIM PËR RESHJE TË MËDHA SHIU";
                }

                $stmtNotif = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, channel, status, sent_at)
                    VALUES (?, ?, ?, 'system', 'sent', NOW())
                ");
                $stmtEmail = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, channel, status, sent_at)
                    VALUES (?, ?, ?, 'email', 'sent', NOW())
                ");

                foreach ($citizens as $c) {
                    // System Dashboard Alert
                    $stmtNotif->execute([$c['id'], $title, $message]);
                    
                    // Email simulation log
                    $stmtEmail->execute([$c['id'], $title, $message]);
                    
                    // Attempt real mail
                    $headers = "MIME-Version: 1.0" . "\r\n";
                    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                    $headers .= "From: emergjencat@rks-gov.net" . "\r\n";
                    
                    $htmlMessage = "
                    <html>
                    <head>
                      <style>
                        @keyframes flashRed {
                          0% { background-color: #ffffff; border-color: #ef4444; box-shadow: 0 0 5px #ef4444; }
                          100% { background-color: #fef2f2; border-color: #b91c1c; box-shadow: 0 0 15px #b91c1c; }
                        }
                        .flashing-alarm {
                          animation: flashRed 0.8s infinite alternate !important;
                          border: 3px solid #ef4444 !important;
                        }
                      </style>
                    </head>
                    <body style='font-family: Arial, sans-serif; color: #1e293b; background-color: #f8fafc; padding: 20px;'>
                      <div class='flashing-alarm' style='max-width: 600px; margin: 0 auto; background: #ffffff; border: 3px solid #ef4444; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); transition: all 0.3s;'>
                        <div style='background: #ef4444; color: #ffffff; padding: 20px; text-align: center;'>
                          <h2 style='margin: 0; font-size: 22px; font-weight: 900; letter-spacing: 1px;'>QENDRA KOMBËTARE E EMERGJENCAVE</h2>
                        </div>
                        <div style='padding: 24px; line-height: 1.6;'>
                          <h3 style='color: #ef4444; margin-top: 0; font-weight: 800;'>" . htmlspecialchars($title) . "</h3>
                          <p>I/E nderuar " . htmlspecialchars($c['full_name']) . ",</p>
                          <p style='font-size: 15px; font-weight: bold; background: #fef2f2; padding: 12px; border-left: 4px solid #ef4444; color: #991b1b;'>" . htmlspecialchars($message) . "</p>
                          <p>Ju lutemi të ndiqni menjëherë udhëzimet e sigurisë shtetërore.</p>
                          <hr style='border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;'>
                          <p style='font-size: 11px; color: #64748b;'>Ky është një mesazh urgjent shtetëror. Mos iu përgjigjni këtij email-i.</p>
                        </div>
                      </div>
                    </body>
                    </html>";
                    
                    sendEmail($c['email'], $title, $htmlMessage);
                }

                $success_msg = "Alarmi emergjent i tipit [" . strtoupper($type) . "] u aktivizua për " . count($citizens) . " qytetarë.";
                echo "<script>$(document).ready(function() { speakText('U aktivizua alarmi emergjent.'); });</script>";

            } catch (PDOException $e) {
                $error_msg = "Gabim gjatë insertimit: " . $e->getMessage();
            }
        }
    }
}

// 2. Handle Archive Action
if (isset($_GET['archive_id'])) {
    $archive_id = intval($_GET['archive_id']);
    try {
        $stmt = $pdo->prepare("UPDATE emergencies SET status = 'archived' WHERE id = ?");
        $stmt->execute([$archive_id]);
        $success_msg = "Alarmi emergjent u arkivua dhe u çaktivizua me sukses.";
        echo "<script>$(document).ready(function() { speakText('Alarmi u arkivua.'); });</script>";
    } catch (PDOException $e) {
        $error_msg = "Gabim gjatë përditësimit: " . $e->getMessage();
    }
}

// Fetch active & history emergencies
$stmtActive = $pdo->query("SELECT * FROM emergencies WHERE status = 'active' ORDER BY started_at DESC");
$active_alarms = $stmtActive->fetchAll();

$stmtPast = $pdo->query("SELECT * FROM emergencies WHERE status = 'archived' ORDER BY started_at DESC LIMIT 10");
$past_alarms = $stmtPast->fetchAll();
?>

<!-- Sidebar & Content Grid -->
<!-- Sidebar -->
<?php include_once '../includes/admin-sidebar.php'; ?>

<!-- Main Content -->
<div class="flex-grow p-6 md:p-8 space-y-6">

    <!-- Header -->
    <div class="border-b border-slate-200 pb-4">
        <h2 class="text-2xl md:text-3xl font-extrabold text-rksBlue flex items-center gap-2">
            <i class="fa-solid fa-radiation text-red-500 animate-pulse"></i>
            <span>Qendra e Emergjencave & Alarmeve</span>
        </h2>
        <p class="text-xs text-slate-500 mt-1">Simuloni alarme të tërmeteve (me numërim mbrapsht 30s/1m), stuhive 12 orë përpara (njoftim i kuq), dhe njoftimeve të shiut.</p>
    </div>

    <!-- Alert Blocks -->
    <?php if (!empty($success_msg)): ?>
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-200 text-xs font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-sm"></i>
            <span><?php echo $success_msg; ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="bg-red-50 text-red-700 p-4 rounded-xl border border-red-200 text-xs font-semibold flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-sm text-red-500"></i>
            <span><?php echo $error_msg; ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Trigger Panel Card -->
        <div class="lg:col-span-1 bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4">
            <h3 class="font-extrabold text-rksBlue text-base border-b border-slate-100 pb-3 flex items-center gap-2">
                <i class="fa-solid fa-bullhorn text-rksGold"></i>
                <span>Simulo dhe Shpërndaj Alarm</span>
            </h3>

            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="trigger_emergency">

                <!-- Type Selection -->
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Tipi i Emergjencës</label>
                    <select name="type" id="alarmType" required class="w-full border border-slate-200 rounded-lg p-2.5 text-xs font-bold text-rksBlue">
                        <option value="earthquake">Tërmet (Earthquake - Alarm i menjëhershëm me countdown)</option>
                        <option value="storm">Stuhi (Storm - Alert i Kuq, 12 orë përpara)</option>
                        <option value="rain">Reshje Shiu (Rain - Alert i verdhë, 7 ditë përpara)</option>
                    </select>
                </div>

                <!-- Municipality -->
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Komuna e Prekur</label>
                    <select name="municipality" required class="w-full border border-slate-200 rounded-lg p-2.5 text-xs">
                        <option value="All">Kosovë (Të gjitha komunat)</option>
                        <option value="Prishtinë">Prishtinë</option>
                        <option value="Prizren">Prizren</option>
                        <option value="Pejë">Pejë</option>
                        <option value="Mitrovicë">Mitrovicë</option>
                        <option value="Gjakovë">Gjakovë</option>
                        <option value="Gjilan">Gjilan</option>
                        <option value="Ferizaj">Ferizaj</option>
                    </select>
                </div>

                <!-- Magnitude (Earthquake only) -->
                <div id="magnitudeGroup">
                    <label class="block text-xs font-bold text-slate-600 mb-1">Magnituda e Tërmetit (Richter)*</label>
                    <input type="number" step="0.1" min="1.0" max="9.9" name="magnitude" value="5.4" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                </div>

                <!-- Countdown Seconds (Earthquake only) -->
                <div id="countdownGroup">
                    <label class="block text-xs font-bold text-slate-600 mb-1">Koha deri në goditje (sekonda)</label>
                    <select name="countdown_seconds" class="w-full border border-slate-200 rounded-lg p-2.5 text-xs font-sans">
                        <option value="30">30 sekonda</option>
                        <option value="60">60 sekonda (1 minut)</option>
                    </select>
                </div>

                <!-- Message -->
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Mesazhi i Njoftimit*</label>
                    <textarea name="message" id="alarmMsg" required rows="4" class="w-full border border-slate-200 rounded-lg p-2 text-xs leading-relaxed">ALARM: Pas pak sekondave pritet goditje tërmeti në Kosovë! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!</textarea>
                </div>

                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-extrabold py-3 px-4 rounded-xl transition shadow flex justify-center items-center gap-2 text-xs uppercase tracking-wider">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Shpërndaj Alarm Shtetëror</span>
                </button>
            </form>
        </div>

        <!-- Active and History Alarms Column -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Active Alerts Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4">
                <h3 class="font-extrabold text-rksBlue text-base border-b border-slate-100 pb-3 flex items-center gap-2 text-red-600">
                    <span class="flex h-3.5 w-3.5 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-red-500"></span>
                    </span>
                    <span>Alarme Aktive në Transmetim</span>
                </h3>

                <?php if (empty($active_alarms)): ?>
                    <div class="py-8 text-center text-slate-400 italic text-xs">
                        Nuk ka alarme emergjente aktive në këtë moment. Qetësi e plotë sizmike dhe meteorologjike.
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($active_alarms as $a): 
                            $bg = ($a['type'] === 'earthquake') ? 'bg-red-50 border-red-200 text-red-800' : (($a['type'] === 'storm') ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-blue-50 border-blue-200 text-blue-800');
                            $icon = ($a['type'] === 'earthquake') ? 'fa-house-crack' : (($a['type'] === 'storm') ? 'fa-cloud-bolt' : 'fa-cloud-showers-heavy');
                        ?>
                            <div class="p-4 rounded-xl border <?php echo $bg; ?> flex justify-between items-start flex-wrap gap-4">
                                <div class="space-y-1.5 flex-grow">
                                    <div class="flex items-center gap-2">
                                        <i class="fa-solid <?php echo $icon; ?> text-lg"></i>
                                        <span class="font-black text-sm uppercase tracking-wide"><?php echo strtoupper($a['type']); ?></span>
                                        <span class="px-2 py-0.5 rounded-full bg-slate-900/10 text-[9px] font-bold">Komuna: <?php echo $a['municipality']; ?></span>
                                        <?php if ($a['magnitude']): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-red-500/10 text-[9px] font-bold text-red-600">Mag: <?php echo $a['magnitude']; ?> Richter</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs font-semibold leading-relaxed"><?php echo htmlspecialchars($a['message']); ?></p>
                                    <p class="text-[9px] text-slate-500 font-medium">Nisur më: <span class="font-sans"><?php echo $a['started_at']; ?></span> (Kohëzgjatja e alarmit: <?php echo $a['countdown_seconds']; ?>s)</p>
                                </div>
                                <a href="?archive_id=<?php echo $a['id']; ?>" class="bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold py-1 px-3 rounded-lg text-[10px] transition shadow-sm">
                                    Arkivo / Çaktivizo
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- History Alerts Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4">
                <h3 class="font-extrabold text-rksBlue text-base border-b border-slate-100 pb-3 flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-slate-400"></i>
                    <span>Logu i Alarmeve të Kaluara (Historiku)</span>
                </h3>

                <?php if (empty($past_alarms)): ?>
                    <div class="py-4 text-center text-slate-400 italic text-xs">Nuk ka alarme në historik.</div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                                    <th class="py-2.5 px-3">Data</th>
                                    <th class="py-2.5 px-3">Tipi</th>
                                    <th class="py-2.5 px-3">Komuna</th>
                                    <th class="py-2.5 px-3">Mesazhi</th>
                                    <th class="py-2.5 px-3 text-center">Statusi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-600">
                                <?php foreach ($past_alarms as $pa): ?>
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="py-2 px-3 font-sans text-[10px] whitespace-nowrap"><?php echo $pa['started_at']; ?></td>
                                        <td class="py-2 px-3 font-bold uppercase text-[10px]"><?php echo $pa['type']; ?></td>
                                        <td class="py-2 px-3 font-semibold"><?php echo $pa['municipality']; ?></td>
                                        <td class="py-2 px-3 text-slate-500 leading-normal"><?php echo htmlspecialchars($pa['message']); ?></td>
                                        <td class="py-2 px-3 text-center">
                                            <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-slate-100 text-slate-400">ARKIVUAR</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

</div>

<!-- Type Change script for default messages -->
<script>
$(document).ready(function() {
    
    // Type change default message handler
    $('#alarmType').on('change', function() {
        const val = $(this).val();
        
        if (val === 'earthquake') {
            $('#magnitudeGroup').slideDown(200);
            $('#countdownGroup').slideDown(200);
            $('#alarmMsg').val('ALARM: Pas pak sekondave pritet goditje tërmeti në Kosovë! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!');
        } else if (val === 'storm') {
            $('#magnitudeGroup').slideUp(200);
            $('#countdownGroup').slideUp(200);
            $('#alarmMsg').val('ALARM METEOROLOGJIK (Rrezik i Kuq): Stuhi e rëndë dhe erëra të forta po afrohen në komunë! Largohuni nga rruga dhe strehohuni menjëherë në hapësira të mbyllura!');
        } else if (val === 'rain') {
            $('#magnitudeGroup').slideUp(200);
            $('#countdownGroup').slideUp(200);
            $('#alarmMsg').val('Rekomandim Moti (Informim): Gjatë 7 ditëve të ardhshme priten reshje të dendura shiu. Kontrolloni drenazhet dhe shmangni zonat pranë lumenjve.');
        }
    });

});
</script>

<?php
include_once '../includes/footer.php';
?>
