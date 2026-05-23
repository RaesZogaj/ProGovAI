<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once '../config/db.php';
include_once '../config/email.php';

// Access Control - Admin or Officer only
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'officer'])) {
    header("Location: ../login.php");
    exit;
}

include_once '../includes/header.php';

$success_msg = "";
$error_msg = "";

// 1. Handle Dispatching Custom Notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_notification') {
    $target_user_id = intval($_POST['target_user_id']);
    $channel = $_POST['channel']; // email, sms, system
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);

    if (!$target_user_id || empty($title) || empty($message)) {
        $error_msg = "Të gjitha fushat janë të obligueshme.";
    } elseif (!in_array($channel, ['email', 'sms', 'system'])) {
        $error_msg = "Kanal jo-valid komunikimi.";
    } else {
        try {
            // Fetch User details for sending email / SMS
            $stmtUsr = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
            $stmtUsr->execute([$target_user_id]);
            $target = $stmtUsr->fetch();

            if (!$target) {
                $error_msg = "Qytetari i përzgjedhur nuk ekziston.";
            } else {
                // Insert into Notifications Log
                $stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, citizen_event_id, title, message, channel, status, sent_at)
                    VALUES (?, NULL, ?, ?, ?, 'sent', NOW())
                ");
                $stmt->execute([$target_user_id, $title, $message, $channel]);
                
                $sent_status_extra = "";
                
                // Act on Channel
                if ($channel === 'email') {
                    // Trigger real email
                    $headers = "MIME-Version: 1.0" . "\r\n";
                    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                    $headers .= "From: proactive@rks-gov.net" . "\r\n";
                    
                    $clean_message_email = str_replace(['[green]', '[yellow]', '[red]', '[red_flash]'], '', $message);
                    
                    // Simple HTML email formatting
                    $htmlMessage = "
                    <html>
                    <head>
                      <title>" . htmlspecialchars($title) . "</title>
                    </head>
                    <body style='font-family: Arial, sans-serif; color: #1e293b; background-color: #f8fafc; padding: 20px;'>
                      <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);'>
                        <div style='background: #0B2545; color: #ffffff; padding: 20px; border-bottom: 4px solid #FFC72C;'>
                          <h2 style='margin: 0; font-size: 20px;'>Qeveria e Kosovës - Portal Proaktiv</h2>
                        </div>
                        <div style='padding: 24px; line-height: 1.6;'>
                          <h3 style='color: #0B2545; margin-top: 0;'>" . htmlspecialchars($title) . "</h3>
                          <p>I/E nderuar " . htmlspecialchars($target['full_name']) . ",</p>
                          <p style='white-space: pre-line;'>" . htmlspecialchars($clean_message_email) . "</p>
                          <hr style='border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;'>
                          <p style='font-size: 11px; color: #64748b;'>Kjo është një adresë e automatizuar shtetërore. Ju lutemi mos u përgjigjni drejtpërdrejt në këtë email.</p>
                        </div>
                      </div>
                    </body>
                    </html>";
                    
                    if (sendEmail($target['email'], $title, $htmlMessage)) {
                        $sent_status_extra = " (Dërguar realisht me SMTP në: {$target['email']})";
                    } else {
                        $sent_status_extra = " (Simuluar në bazë të dhënash, dështoi dërgimi SMTP)";
                    }
                } elseif ($channel === 'sms') {
                    $sent_status_extra = " (Simuluar me SMS drejt: {$target['phone']})";
                }

                $success_msg = "Njoftimi u dërgua me sukses për qytetarin {$target['full_name']}{$sent_status_extra}.";
                
                // Speech notification
                echo "<script>$(document).ready(function() { speakText('Njoftimi u dërgua me sukses.'); });</script>";
            }
        } catch (PDOException $e) {
            $error_msg = "Gabim gjatë dërgimit: " . $e->getMessage();
        }
    }
}

// Fetch all notifications (Logs) for display
$stmtLogs = $pdo->query("
    SELECT n.*, u.full_name, u.personal_number 
    FROM notifications n
    JOIN users u ON n.user_id = u.id
    ORDER BY n.sent_at DESC
    LIMIT 30
");
$logs = $stmtLogs->fetchAll();

// Fetch citizens list for target dropdown selection
$stmtCits = $pdo->query("SELECT id, full_name, personal_number FROM users WHERE role = 'citizen' ORDER BY full_name ASC");
$citizens = $stmtCits->fetchAll();
?>

    <!-- Sidebar -->
    <?php include_once '../includes/admin-sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-grow p-6 md:p-8 space-y-6">

        <!-- Top Header section -->
        <div class="flex justify-between items-center flex-wrap gap-4 border-b border-slate-200 pb-4">
            <div>
                <h2 class="text-2xl md:text-3xl font-extrabold text-rksBlue">Komunikimi Proaktiv (Email & SMS)</h2>
                <p class="text-xs text-slate-500 mt-1">Dërgoni njoftime të personalizuara dhe monitoroni regjistrin e emailave dhe SMS-ve.</p>
            </div>
            <button id="toggleFormBtn" class="bg-rksBlue hover:bg-rksBlueDark text-white font-bold text-xs py-2 px-4 rounded-lg shadow transition flex items-center gap-1">
                <i class="fa-solid fa-paper-plane"></i> Shkruaj Njoftim të Ri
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

        <!-- Write New Notification Form Card (Collapsible) -->
        <div id="writeNotificationCard" class="bg-white rounded-2xl shadow-md border border-slate-100 p-6 space-y-4 hidden">
            <h3 class="font-bold text-rksBlue text-lg flex items-center gap-2 border-b border-slate-100 pb-3">
                <i class="fa-solid fa-envelope-open-text text-rksGold"></i>
                <span>Dërgo Njoftim / Email / SMS Manual</span>
            </h3>

            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="send_notification">

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Zgjedh Qytetarin Target*</label>
                        <select name="target_user_id" required class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                            <option value="">-- Zgjedh Qytetarin --</option>
                            <?php foreach ($citizens as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['full_name']); ?> (ID: <?php echo htmlspecialchars($c['personal_number']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Kanali i Komunikimit*</label>
                        <select name="channel" required class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                            <option value="email">Email Adresa (Mbrojtje HTML)</option>
                            <option value="sms">SMS Telefonik (Simuluar)</option>
                            <option value="system">Vetëm Njoftim Sistemi (Portal Alert)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Simulo Afat Skadimi (Preset)</label>
                        <select id="presetAlert" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-bold text-indigo-700 bg-indigo-50">
                            <option value="">-- Nuk ka (Standard) --</option>
                            <option value="30_leternjoftimi">Letërnjoftimi skadon pas 30 ditësh (Gjelbër)</option>
                            <option value="15_pasaporta">Pasaporta skadon pas 15 ditësh (Verdhë)</option>
                            <option value="7_leja_kerrit">Leja e Vozitjes skadon pas 7 ditësh (Kuqe)</option>
                            <option value="1_regjistrimi_kerrit">Regjistrimi i Kerit skadon pas 1 dite (Kuqe Flash)</option>
                            <option value="30_vaksinimi_femijes">Vaksinimi i Fëmijës skadon pas 30 ditësh (Gjelbër)</option>
                            <option value="15_vaksinimi_kafshve">Vaksinimi i Kafshëve skadon pas 15 ditësh (Verdhë)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Titulli i Mesazhit*</label>
                        <input type="text" name="title" required placeholder="p.sh. Thirrje për regjistrim vote" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-bold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Përmbajtja e Mesazhit*</label>
                    <textarea name="message" required rows="5" placeholder="Shkruani mesazhin tuaj zyrtar këtu..." class="w-full border border-slate-200 rounded-lg p-2 text-xs leading-relaxed"></textarea>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="submit" class="bg-rksBlue hover:bg-rksBlueDark text-white font-bold text-xs py-2 px-5 rounded-lg shadow transition flex items-center gap-1">
                        <i class="fa-solid fa-share"></i> Nis Njoftimin
                    </button>
                    <button type="button" id="cancelFormBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs py-2 px-5 rounded-lg transition">
                        Anulo
                    </button>
                </div>
            </form>
        </div>

        <!-- Sent Logs Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
            <h3 class="font-bold text-rksBlue text-lg">Regjistri i Njoftimeve të Dërguara (Logs)</h3>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                            <th class="py-3 px-4">Qytetari Target</th>
                            <th class="py-3 px-4">Kanal</th>
                            <th class="py-3 px-4">Titulli / Mesazhi</th>
                            <th class="py-3 px-4">Koha e Nisjes</th>
                            <th class="py-3 px-4">Statusi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400 italic">Nuk ka asnjë njoftim të dërguar aktualisht.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $l): 
                                $channelIcon = 'fa-bell';
                                $channelColor = 'text-indigo-600';
                                if ($l['channel'] === 'email') {
                                    $channelIcon = 'fa-envelope';
                                    $channelColor = 'text-blue-600';
                                } elseif ($l['channel'] === 'sms') {
                                    $channelIcon = 'fa-comment-sms';
                                    $channelColor = 'text-emerald-600';
                                }
                            ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-4 font-bold text-slate-800">
                                        <p><?php echo htmlspecialchars($l['full_name']); ?></p>
                                        <p class="text-[9px] text-slate-400 font-sans"><?php echo htmlspecialchars($l['personal_number']); ?></p>
                                    </td>
                                    <td class="py-3 px-4 font-sans text-center">
                                        <span class="<?php echo $channelColor; ?> text-sm" title="<?php echo strtoupper($l['channel']); ?>">
                                            <i class="fa-solid <?php echo $channelIcon; ?>"></i>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 max-w-sm">
                                        <p class="font-bold text-rksBlue"><?php echo htmlspecialchars($l['title']); ?></p>
                                        <p class="text-slate-500 text-[10px] truncate leading-normal" title="<?php echo htmlspecialchars($l['message']); ?>">
                                            <?php echo htmlspecialchars($l['message']); ?>
                                        </p>
                                    </td>
                                    <td class="py-3 px-4 font-sans text-slate-500">
                                        <?php echo formatDateAl($l['sent_at']) . ' ' . date('H:i:s', strtotime($l['sent_at'])); ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded text-[10px]">
                                            SENT
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

<!-- Toggle Write Form script -->
<script>
$(document).ready(function() {
    $('#toggleFormBtn, #cancelFormBtn').on('click', function() {
        $('#writeNotificationCard').slideToggle(300);
    });

    $('#presetAlert').on('change', function() {
        const val = $(this).val();
        const titleInput = $('input[name="title"]');
        const messageInput = $('textarea[name="message"]');
        
        if (!val) {
            titleInput.val('');
            messageInput.val('');
            return;
        }
        
        let title = '';
        let msg = '';
        
        switch(val) {
            case '30_leternjoftimi':
                title = 'Rinovimi i Letërnjoftimit';
                msg = 'Sistemi e-Kosova ju njofton se dokumenti juaj Letërnjoftimi skadon pas 30 ditësh. Ju lutemi planifikoni rinovimin në kohë për të shmangur penalitetet. [green]';
                break;
            case '15_pasaporta':
                title = 'Vëmendje: Skadimi i Pasaportës';
                msg = 'Vëmendje: Pasaporta juaj biometrike skadon pas 15 ditësh. Rekomandohet të aplikoni pranë zyrave të ARC sa më shpejt. [yellow]';
                break;
            case '7_leja_kerrit':
                title = 'RREZIK: Skadimi i Patentë Shoferit';
                msg = 'Patentë Shoferi juaj skadon pas vetëm 7 ditësh! Ky është një njoftim emergjent për të kryer renovimin e lejes së vozitjes. [red]';
                break;
            case '1_regjistrimi_kerrit':
                title = 'RREZIK KRITIK: Skadimi i Regjistrimit të Automjetit';
                msg = 'Regjistrimi i automjetit tuaj do të skadojë NESËR! Ju lutemi paguani taksën rrugore dhe kryeni regjistrimin menjëherë. [red_flash]';
                break;
            case '30_vaksinimi_femijes':
                title = 'Afati i Vaksinimit të Fëmijës';
                msg = 'Ju njoftojmë se afati kohor i vaksinimit të fëmijës tuaj (vaksinimi i detyrueshëm MMR) është pas 30 ditësh. [green]';
                break;
            case '15_vaksinimi_kafshve':
                title = 'Afati i Vaksinimit të Kafshëve shtëpiake';
                msg = 'Vaksinimi i detyrueshëm i kafshës tuaj kundër tërbimit skadon pas 15 ditësh. Ju lutemi vizitoni veterinerin tuaj. [yellow]';
                break;
        }
        
        titleInput.val(title);
        messageInput.val(msg);
    });
});
</script>

<?php
include_once '../includes/footer.php';
?>
