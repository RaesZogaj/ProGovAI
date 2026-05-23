<?php
include_once '../config/db.php';
include_once '../includes/header.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// Handle profile update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    if (empty($email) || empty($phone)) {
        $error_msg = "Të gjitha fushat e kontaktit duhet të plotësohen.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Format jo-valid i email-it.";
    } else {
        // Update user
        $stmt = $pdo->prepare("UPDATE users SET email = ?, phone = ? WHERE id = ?");
        if ($stmt->execute([$email, $phone, $user_id])) {
            $success_msg = "Të dhënat tuaja të kontaktit u përditësuan me sukses!";
            // Update session email
            $_SESSION['email'] = $email;
        } else {
            $error_msg = "Ndodhi një gabim gjatë përditësimit.";
        }
    }
}

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>

<!-- Profile Container -->
<div class="space-y-6">

    <!-- Breadcrumb -->
    <nav class="flex text-xs md:text-sm text-slate-500 font-medium">
        <a href="dashboard.php" class="hover:text-rksBlue flex items-center gap-1">
            <i class="fa-solid fa-house"></i> Dashboard
        </a>
        <span class="mx-2 text-slate-400">/</span>
        <span class="text-rksBlue font-bold">Profili Im</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Update details form (Left 2 columns) -->
        <div class="lg:col-span-2 space-y-6">
            
            <div class="bg-white rounded-2xl shadow-md border border-slate-100 p-6 md:p-8 space-y-6">
                <div>
                    <h3 class="font-extrabold text-xl md:text-2xl text-rksBlue flex items-center gap-2">
                        <i class="fa-solid fa-user-pen text-rksGold"></i>
                        <span>Përditëso të Dhënat e Kontaktit</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">
                        Mbani kontaktet tuaja të përditësuara në mënyrë që shteti të mund t'ju njoftojë automatikisht për ngjarjet proaktive.
                    </p>
                </div>

                <?php if (!empty($success_msg)): ?>
                    <div class="bg-emerald-50 text-emerald-700 p-3 rounded-lg border border-emerald-200 text-xs font-semibold flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span><?php echo $success_msg; ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_msg)): ?>
                    <div class="bg-red-50 text-red-700 p-3 rounded-lg border border-red-200 text-xs font-semibold flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span><?php echo $error_msg; ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="space-y-4">
                    
                    <!-- Read-Only official fields -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase">Emri dhe Mbiemri (Zyrtar)</label>
                            <p class="text-sm font-bold text-slate-700 mt-0.5"><?php echo htmlspecialchars($user['full_name']); ?></p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase">Numri Personal (ID)</label>
                            <p class="text-sm font-bold text-slate-700 mt-0.5 font-sans"><?php echo htmlspecialchars($user['personal_number']); ?></p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase">Data e Lindjes</label>
                            <p class="text-sm font-bold text-slate-700 mt-0.5 font-sans"><?php echo formatDateAl($user['birth_date']); ?></p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase">Gjinia</label>
                            <p class="text-sm font-bold text-slate-700 mt-0.5"><?php echo $user['gender'] === 'M' ? 'Mashkull' : 'Femër'; ?></p>
                        </div>
                    </div>

                    <hr class="border-slate-100">

                    <!-- Editable contact fields -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Adresa e Email-it</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                                    <i class="fa-solid fa-envelope"></i>
                                </span>
                                <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>" class="w-full pl-10 pr-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rksBlue text-sm">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Numri i Telefonit (për SMS)</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                                    <i class="fa-solid fa-phone"></i>
                                </span>
                                <input type="text" name="phone" required value="<?php echo htmlspecialchars($user['phone']); ?>" class="w-full pl-10 pr-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rksBlue text-sm font-sans">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="simplified-btn bg-rksBlue hover:bg-rksBlueDark text-white font-bold py-2.5 px-6 rounded-lg transition shadow flex items-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> Ruaj Ndryshimet
                    </button>

                </form>
            </div>

        </div>

        <!-- Right Side: Preferences and Info cards -->
        <div class="space-y-6">
            
            <!-- Quick Accessibility Dashboard card -->
            <div class="bg-white rounded-2xl shadow-md border border-slate-100 p-6 space-y-4">
                <h4 class="font-bold text-rksBlue text-lg flex items-center gap-2">
                    <i class="fa-solid fa-universal-access text-rksGold"></i>
                    <span>Cilësimet e Qasjes</span>
                </h4>
                <p class="text-xs text-slate-500">Mundësoni vegla shtesë ndihmëse për lehtësi në përdorim:</p>
                
                <div class="space-y-3 pt-2">
                    
                    <!-- Simple mode checklist input -->
                    <label class="flex items-center justify-between p-3 bg-slate-50 rounded-lg border border-slate-100 cursor-pointer hover:bg-slate-100 transition">
                        <span class="text-xs font-semibold text-slate-700">Mënyra e Thjeshtë (Zmadhim teksti)</span>
                        <input type="checkbox" id="simplifiedCheckbox" class="rounded border-slate-300 text-rksBlue focus:ring-rksBlue w-4.5 h-4.5">
                    </label>

                    <!-- Contrast checkbox -->
                    <label class="flex items-center justify-between p-3 bg-slate-50 rounded-lg border border-slate-100 cursor-pointer hover:bg-slate-100 transition">
                        <span class="text-xs font-semibold text-slate-700 font-sans">Pamja me Kontrast të Lartë</span>
                        <input type="checkbox" id="contrastCheckbox" class="rounded border-slate-300 text-rksBlue focus:ring-rksBlue w-4.5 h-4.5">
                    </label>

                </div>
            </div>

            <!-- Official State Info Card -->
            <div class="bg-gradient-to-br from-indigo-50 to-sky-50 rounded-2xl border border-indigo-100 p-6 text-center space-y-3">
                <i class="fa-solid fa-landmark text-rksBlue text-3xl"></i>
                <h4 class="font-bold text-rksBlue text-sm">Regjistri Qendror Civil</h4>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Të dhënat tuaja zyrtare (Emri, Datëlindja, Gjinia) merren drejtpërdrejt nga Regjistri Qendror Civil i Republikës së Kosovës.
                </p>
                <p class="text-[11px] text-slate-400">
                    Për të korrigjuar ndonjë gabim në emër ose datëlindje, duhet të vizitoni Qendrën e Regjistrimit Civil në komunën tuaj.
                </p>
            </div>

        </div>

    </div>

</div>

<!-- Sync checkboxes on Profile page with the top-header controls -->
<script>
$(document).ready(function() {
    
    // Checkbox simplified-mode controller
    $('#simplifiedCheckbox').on('change', function() {
        $('#toggleSimplified').trigger('click');
    });

    // Checkbox contrast controller
    $('#contrastCheckbox').on('change', function() {
        $('#toggleContrast').trigger('click');
    });
    
    // Set checked states initially
    $('#simplifiedCheckbox').prop('checked', $('body').hasClass('simplified-mode'));
    $('#contrastCheckbox').prop('checked', $('body').hasClass('high-contrast'));

});
</script>

<?php
include_once '../includes/footer.php';
?>
