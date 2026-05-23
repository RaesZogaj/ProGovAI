<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once 'config/db.php';
include_once 'config/email.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: logout.php");
    exit;
}

if ($user['role'] !== 'citizen') {
    header("Location: admin/dashboard.php");
    exit;
}

// If already set up, redirect to their dashboard
if (intval($user['is_first_login']) === 0) {
    if ($user['role'] === 'citizen') {
        header("Location: citizen/dashboard.php");
    } else {
        header("Location: admin/dashboard.php");
    }
    exit;
}

include_once 'includes/header.php';

$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($email) || empty($new_password) || empty($confirm_password)) {
        $error_msg = "Të gjitha fushat janë të obligueshme.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Format jo-valid i email-it.";
    } elseif (strlen($new_password) < 6) {
        $error_msg = "Fjalëkalimi i ri duhet të jetë së paku 6 karaktere.";
    } elseif ($new_password !== $confirm_password) {
        $error_msg = "Fjalëkalimet nuk përputhen.";
    } else {
        try {
            // Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update user in DB
            $stmtUpdate = $pdo->prepare("UPDATE users SET email = ?, password = ?, is_first_login = 0 WHERE id = ?");
            if ($stmtUpdate->execute([$email, $hashed_password, $user_id])) {
                // Update session
                $_SESSION['email'] = $email;
                
                $success_msg = "Llogaria juaj u konfigurua me sukses! Po ju ridrejtojmë në portal...";
                
                // Add a welcome notification
                $welcome_title = "Mirësevini në e-Kosova Proaktive!";
                $welcome_msg = "I/E nderuar " . $user['full_name'] . ",\n\nFaleminderit që përditësuat llogarinë tuaj shtetërore. Tani do të pranoni njoftime proaktive drejtpërdrejt në email-in tuaj.";
                
                $stmtNotif = $pdo->prepare("
                    INSERT INTO notifications (user_id, title, message, channel, status, sent_at)
                    VALUES (?, ?, ?, 'system', 'sent', NOW())
                ");
                $stmtNotif->execute([$user_id, $welcome_title, $welcome_msg]);
                
                // Send real SMTP welcome email
                $welcomeHtml = "
                <html>
                <body style='font-family: Arial, sans-serif; color: #1e293b; background-color: #f8fafc; padding: 20px;'>
                  <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #0b2545; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);'>
                    <div style='background: #0B2545; color: #ffffff; padding: 20px; border-bottom: 4px solid #FFC72C;'>
                      <h2 style='margin: 0; font-size: 20px;'>Qeveria e Kosovës - Portal Proaktiv</h2>
                    </div>
                    <div style='padding: 24px; line-height: 1.6;'>
                      <h3 style='color: #0B2545; margin-top: 0;'>Mirësevini në e-Kosova Proaktive!</h3>
                      <p>I/E nderuar " . htmlspecialchars($user['full_name']) . ",</p>
                      <p>Faleminderit që përditësuat llogarinë tuaj shtetërore. Tani keni qasje të plotë në shërbimet tona proaktive dhe do të pranoni njoftime direkte me kohë për çdo dokument ose ngjarje të rëndësishme jetësore.</p>
                      <hr style='border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;'>
                      <p style='font-size: 11px; color: #64748b;'>Kjo është një adresë e automatizuar shtetërore. Ju lutemi mos u përgjigjni drejtpërdrejt në këtë email.</p>
                    </div>
                  </div>
                </body>
                </html>";
                sendEmail($email, $welcome_title, $welcomeHtml);
                
                // Redirect using JavaScript after a brief pause
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'citizen/dashboard.php';
                    }, 2500);
                </script>";
            } else {
                $error_msg = "Ndodhi një gabim gjatë përditësimit të të dhënave.";
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $error_msg = "Ky email tashmë përdoret nga një qytetar tjetër.";
            } else {
                $error_msg = "Gabim në bazën e të dhënave: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="max-w-md mx-auto my-8">
    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 md:p-8 space-y-6 relative overflow-hidden">
        <!-- Gold Accent Top -->
        <div class="absolute top-0 left-0 right-0 h-2 bg-rksGold"></div>

        <!-- Title -->
        <div class="text-center space-y-2 pt-2">
            <div class="inline-flex p-3 bg-rksBlue text-white rounded-2xl shadow-inner">
                <i class="fa-solid fa-key text-2xl text-rksGold"></i>
            </div>
            <h3 class="font-black text-2xl text-rksBlue">Hapi i Parë i Sigurisë</h3>
            <p class="text-xs text-slate-400">Përditësoni email-in dhe fjalëkalimin tuaj për të vazhduar.</p>
        </div>

        <!-- Notifications/Alerts -->
        <?php if (!empty($success_msg)): ?>
            <div class="bg-emerald-50 text-emerald-700 p-3.5 rounded-xl border border-emerald-200 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-sm"></i>
                <span><?php echo $success_msg; ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="bg-red-50 text-red-700 p-3.5 rounded-xl border border-red-200 text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-sm text-red-500"></i>
                <span><?php echo $error_msg; ?></span>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" action="" class="space-y-4">
            
            <!-- Email Input -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Adresa e Email-it (për njoftime)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <i class="fa-solid fa-envelope"></i>
                    </span>
                    <input type="email" name="email" required value="" placeholder="emri.mbiemri@gmail.com" class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rksBlue text-sm">
                </div>
            </div>

            <!-- New Password Input -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Fjalëkalimi i Ri</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input type="password" id="new_password" name="new_password" required placeholder="Së paku 6 karaktere" class="w-full pl-10 pr-10 py-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rksBlue text-sm">
                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-rksBlue toggle-pwd-btn" data-target="new_password">
                        <i class="fa-solid fa-eye toggle-pwd-icon"></i>
                    </button>
                </div>
            </div>

            <!-- Confirm Password Input -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Konfirmo Fjalëkalimin</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Përsërit fjalëkalimin" class="w-full pl-10 pr-10 py-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rksBlue text-sm">
                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-rksBlue toggle-pwd-btn" data-target="confirm_password">
                        <i class="fa-solid fa-eye toggle-pwd-icon"></i>
                    </button>
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="w-full bg-rksBlue hover:bg-rksBlueDark text-white font-extrabold py-3.5 px-4 rounded-xl transition-all shadow-md hover:shadow-lg flex justify-center items-center gap-2">
                <i class="fa-solid fa-check-double text-sm text-rksGold"></i> 
                <span>Mbaro Konfigurimin</span>
            </button>

        </form>

        <div class="flex items-center justify-center gap-1.5 text-[10px] text-slate-400 font-bold uppercase tracking-wider">
            <i class="fa-solid fa-user-lock text-rksBlue"></i>
            <span>Ndryshimi është i detyrueshëm në kyçjen e parë</span>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Password visibility toggle handler
    $('.toggle-pwd-btn').on('click', function() {
        const targetId = $(this).attr('data-target');
        const input = $('#' + targetId);
        const icon = $(this).find('.toggle-pwd-icon');

        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
            speakText("U bë i dukshëm fjalëkalimi");
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
            speakText("U fsheh fjalëkalimi");
        }
    });
});
</script>

<?php
include_once 'includes/footer.php';
?>
