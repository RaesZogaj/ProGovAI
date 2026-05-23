<?php
include_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'citizen') {
        header("Location: citizen/dashboard.php");
    } else {
        header("Location: admin/dashboard.php");
    }
    exit;
}

$error_message = "";

// Handle login submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input']); // can be email or personal number
    $password = $_POST['password'];

    if (empty($login_input) || empty($password)) {
        $error_message = "Ju lutemi plotësoni të gjitha fushat.";
    } else {
        // Find user by email OR personal number
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR personal_number = ?");
        $stmt->execute([$login_input, $login_input]);
        $user = $stmt->fetch();

        if ($user) {
            // Check password - supports both bcrypt hash and plain text
            $password_valid = false;
            
            // First try bcrypt verification
            if (password_verify($password, $user['password'])) {
                $password_valid = true;
            }
            // If bcrypt fails, check if it's plain text (for backward compatibility or testing)
            else if ($user['password'] === $password) {
                $password_valid = true;
                // Optional: Upgrade to hash for better security
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $updateStmt->execute([$hashed, $user['id']]);
            }
            
            if ($password_valid) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['personal_number'] = $user['personal_number'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];

                // Redirect based on first login state
                if ($user['role'] === 'citizen' && intval($user['is_first_login']) === 1) {
                    header("Location: change-password.php");
                } else {
                    if ($user['role'] === 'citizen') {
                        header("Location: citizen/dashboard.php");
                    } else {
                        header("Location: admin/dashboard.php");
                    }
                }
                exit;
            } else {
                $error_message = "Numri Personal/Email ose Fjalëkalimi është i pasaktë.";
            }
        } else {
            $error_message = "Numri Personal/Email ose Fjalëkalimi është i pasaktë.";
        }
    }
}

// Include header only after redirects are completed to avoid "headers already sent"
include_once 'includes/header.php';
?>

<div class="py-4 md:py-8">
    
    <!-- Hero Header / Split Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
        
        <!-- Left Column: Branding and System Pitch -->
        <div class="lg:col-span-7 flex flex-col justify-between space-y-6">
            
            <div class="space-y-4">
                <!-- Ribbon Tag -->
                <div class="inline-flex items-center gap-2 bg-gradient-to-r from-rksBlue/10 to-indigo-50 border border-rksBlue/20 px-3 py-1 rounded-full text-xs font-bold text-rksBlue">
                    <span class="w-2 h-2 rounded-full bg-rksGold animate-pulse"></span>
                    <span>Moduli Proaktiv v1.4</span>
                </div>
                
                <!-- Main Catchy Title -->
                <h2 class="text-3xl md:text-5xl lg:text-6xl font-black text-rksBlue leading-tight tracking-tight">
                    Shteti që mendon <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-rksBlue to-indigo-600">për ju.</span>
                </h2>
                
                <!-- Subtitle / Pitch -->
                <p class="text-slate-600 text-sm md:text-base leading-relaxed max-w-2xl">
                    Mirësevini në modulin e ri proaktiv të <strong>e-Kosova</strong>. Ky sistem parashikon nevojat tuaja administrative përpara se t'i kërkoni ato. Kur mbushni 18 vjet, kur ju skadon dokumenti, kur hapni biznes apo kur afroheni drejt pensionit - platforma ju njofton paraprakisht dhe ju ofron udhëzimet hap pas hapi.
                </p>
            </div>

            <!-- Milestone Showcase Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                
                <!-- Card 1: Turning 18 -->
                <div class="bg-white border border-slate-100 rounded-xl p-4 shadow-sm hover:shadow transition duration-200 flex gap-3 items-start">
                    <div class="bg-indigo-50 text-rksBlue p-2.5 rounded-lg">
                        <i class="fa-solid fa-cake-candles text-sm"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-slate-800 text-xs uppercase tracking-wide">Mbushja e moshës 18</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Letërnjoftimi i parë, regjistrimi në listën e votuesve dhe patent shoferi.</p>
                    </div>
                </div>

                <!-- Card 2: Document Expiry -->
                <div class="bg-white border border-slate-100 rounded-xl p-4 shadow-sm hover:shadow transition duration-200 flex gap-3 items-start">
                    <div class="bg-indigo-50 text-rksBlue p-2.5 rounded-lg">
                        <i class="fa-solid fa-id-card text-sm"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-slate-800 text-xs uppercase tracking-wide">Skadimi i dokumenteve</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Alarme 30 ditë para skadimit të letërnjoftimit apo pasaportës.</p>
                    </div>
                </div>

                <!-- Card 3: New Business Registration -->
                <div class="bg-white border border-slate-100 rounded-xl p-4 shadow-sm hover:shadow transition duration-200 flex gap-3 items-start">
                    <div class="bg-indigo-50 text-rksBlue p-2.5 rounded-lg">
                        <i class="fa-solid fa-building text-sm"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-slate-800 text-xs uppercase tracking-wide">Biznesi i Ri (ARBK)</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Deklarimi i parë i taksave në ATK, fiskalizimi dhe llogaria bankare.</p>
                    </div>
                </div>

                <!-- Card 4: Retirement -->
                <div class="bg-white border border-slate-100 rounded-xl p-4 shadow-sm hover:shadow transition duration-200 flex gap-3 items-start">
                    <div class="bg-indigo-50 text-rksBlue p-2.5 rounded-lg">
                        <i class="fa-solid fa-person-walking-with-cane text-sm"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-slate-800 text-xs uppercase tracking-wide font-sans">Moshimi & Pensionimi</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Aplikimi për pensionin bazë, sigurimi shëndetësor dhe lehtësimet sociale.</p>
                    </div>
                </div>

            </div>

        </div>

        <!-- Right Column: Stunning Login Form -->
        <div class="lg:col-span-5 flex flex-col justify-center">
            
            <div class="bg-white/80 backdrop-blur-md rounded-3xl shadow-xl border border-slate-100 p-6 md:p-8 space-y-6 relative overflow-hidden">
                <!-- Ribbon Corner Accent -->
                <div class="absolute top-0 right-0 w-28 h-28 bg-rksGold/15 rounded-bl-full -z-10"></div>
                
                <!-- Form Header -->
                <div class="text-center space-y-2">
                    <div class="inline-flex p-3 bg-rksBlue text-white rounded-2xl shadow-inner">
                        <i class="fa-solid fa-fingerprint text-2xl"></i>
                    </div>
                    <h3 class="font-black text-2xl text-rksBlue">Kyçja në Portalin Proaktiv</h3>
                    <p class="text-xs text-slate-400">Përdorni Numrin Personal të Republikës së Kosovës</p>
                </div>

                <!-- Error Box -->
                <?php if (!empty($error_message)): ?>
                    <div class="bg-red-50 text-red-700 p-3.5 rounded-xl border border-red-200 text-xs font-semibold flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                        <span><?php echo htmlspecialchars($error_message); ?></span>
                    </div>
                <?php endif; ?>

                <!-- Form -->
                <form method="POST" action="" class="space-y-4">
                    
                    <!-- Username Input -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Email ose Numri Personal (10 shifra)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                                <i class="fa-solid fa-id-card-clip"></i>
                            </span>
                            <input type="text" id="login_input" name="login_input" required placeholder="p.sh. 1234567890" class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rksBlue focus:border-transparent text-sm transition">
                        </div>
                    </div>

                    <!-- Password Input -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Fjalëkalimi</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <input type="password" id="password" name="password" required placeholder="••••••••" class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rksBlue focus:border-transparent text-sm transition">
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full bg-rksBlue hover:bg-rksBlueDark text-white font-extrabold py-3.5 px-4 rounded-xl transition-all shadow-md hover:shadow-lg flex justify-center items-center gap-2">
                        <i class="fa-solid fa-right-to-bracket text-sm"></i> 
                        <span>Kyçu Sigurt</span>
                    </button>

                </form>

                <!-- Secure stamp -->
                <div class="flex items-center justify-center gap-1.5 text-[10px] text-slate-400 font-bold uppercase tracking-wider">
                    <i class="fa-solid fa-shield-halved text-rksBlue"></i>
                    <span>Sistemi i Sigurisë Kombëtare e-RKS</span>
                </div>

            </div>

        </div>

    </div>

    <!-- Quick Access Demo Accounts Card -->
    <div class="mt-12 bg-white rounded-3xl p-6 md:p-8 border border-slate-100 shadow-sm space-y-6">
        
        <div class="space-y-1.5 border-b border-slate-100 pb-4">
            <h4 class="font-extrabold text-rksBlue text-base md:text-lg flex items-center gap-2">
                <i class="fa-solid fa-flask text-rksGold animate-bounce"></i> 
                <span>Rolet e përdoruesve</span>
            </h4>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
            
            <!-- Admin -->
            <button class="bg-slate-50 hover:bg-slate-100/80 border border-slate-200 text-left p-4 rounded-2xl shadow-sm transition hover-lift group">
                <div class="flex items-center justify-between mb-2">
                    <span class="bg-red-50 text-red-700 text-[9px] font-bold px-2 py-0.5 rounded font-sans uppercase">Admin</span>
                    <i class="fa-solid fa-user-gear text-slate-400 group-hover:text-red-700 text-sm"></i>
                </div>
                <p class="text-xs font-black text-slate-700">Administratori</p>
                <p class="text-[10px] text-slate-400 mt-1 leading-snug">Menaxhon trigerat e ngjarjeve, skanimet dhe listat e hapave.
                </p>
            </button>
            
            <!-- State Officer -->
            <button  class="bg-slate-50 hover:bg-slate-100/80 border border-slate-200 text-left p-4 rounded-2xl shadow-sm transition hover-lift group">
                <div class="flex items-center justify-between mb-2">
                    <span class="bg-amber-50 text-amber-700 text-[9px] font-bold px-2 py-0.5 rounded font-sans uppercase">Zyrtar</span>
                    <i class="fa-solid fa-user-tie text-slate-400 group-hover:text-amber-700 text-sm"></i>
                </div>
                <p class="text-xs font-black text-slate-700 font-sans">Valon Kastrati</p>
                <p class="text-[10px] text-slate-400 mt-1 leading-snug">Zyrtar shtetëror për qytetarë dhe verifikime.</p>
            </button>

            <!-- Citizen: 18 years old -->
            <button  class="bg-slate-50 hover:bg-slate-100/80 border border-slate-200 text-left p-4 rounded-2xl shadow-sm transition hover-lift group">
                <div class="flex items-center justify-between mb-2">
                    <span class="bg-blue-50 text-blue-700 text-[9px] font-bold px-2 py-0.5 rounded font-sans uppercase">18 Vjeç</span>
                    <i class="fa-solid fa-cake-candles text-slate-400 group-hover:text-blue-700 text-sm"></i>
                </div>
                <p class="text-xs font-black text-slate-700">Liridon Gashi</p>
                <p class="text-[10px] text-slate-400 mt-1 leading-snug">Ka mbushur 18 vjet. Trigeron letërnjoftimin e parë.</p>
            </button>

            <!-- Citizen: Business Owner -->
            <button class="bg-slate-50 hover:bg-slate-100/80 border border-slate-200 text-left p-4 rounded-2xl shadow-sm transition hover-lift group">
                <div class="flex items-center justify-between mb-2">
                    <span class="bg-emerald-50 text-emerald-700 text-[9px] font-bold px-2 py-0.5 rounded font-sans uppercase">Biznes</span>
                    <i class="fa-solid fa-briefcase text-slate-400 group-hover:text-emerald-700 text-sm"></i>
                </div>
                <p class="text-xs font-black text-slate-700">Arbër Krasniqi</p>
                <p class="text-[10px] text-slate-400 mt-1 leading-snug">Biznes i ri në ARBK. Trigeron ATK deklarimin e parë.</p>
            </button>

            <!-- Citizen: Approaching Retirement -->
            <button  class="bg-slate-50 hover:bg-slate-100/80 border border-slate-200 text-left p-4 rounded-2xl shadow-sm transition hover-lift group">
                <div class="flex items-center justify-between mb-2">
                    <span class="bg-purple-50 text-purple-700 text-[9px] font-bold px-2 py-0.5 rounded font-sans uppercase">Pensionist</span>
                    <i class="fa-solid fa-person-walking-with-cane text-slate-400 group-hover:text-purple-700 text-sm"></i>
                </div>
                <p class="text-xs font-black text-slate-700">Bajram Morina</p>
                <p class="text-[10px] text-slate-400 mt-1 leading-snug font-sans">Afrohet 65 vjeç. Trigeron pensionin bazë shtetëror.</p>
            </button>

            <!-- Citizen: Insert Database User -->
            <button  class="bg-slate-50 hover:bg-slate-100/80 border border-slate-200 text-left p-4 rounded-2xl shadow-sm transition hover-lift group">
                <div class="flex items-center justify-between mb-2">
                    <span class="bg-pink-50 text-pink-700 text-[9px] font-bold px-2 py-0.5 rounded font-sans uppercase">User Test</span>
                    <i class="fa-solid fa-user-plus text-slate-400 group-hover:text-pink-700 text-sm"></i>
                </div>
                <p class="text-xs font-black text-slate-700">Test User</p>
                <p class="text-[10px] text-slate-400 mt-1 leading-snug font-sans">Llogari e krijuar rishtazi për testimi e regjistrimit.</p>
            </button>

        </div>

        <!-- Encryption Information Shield banner -->


    </div>

</div>

<!-- Quick Login Animation Javascript -->
<script>
function fastLogin(user, pwd) {
    $('#login_input').val(user);
    $('#password').val(pwd);
    
    // Add visual cues
    $('form button[type="submit"]')
        .removeClass('bg-rksBlue hover:bg-rksBlueDark')
        .addClass('bg-rksGold hover:bg-rksGoldHover text-rksBlue')
        .html('<i class="fa-solid fa-spinner fa-spin"></i> Po hyn automatikisht...');
        
    setTimeout(function() {
        $('form').submit();
    }, 600);
}
</script>

<?php
include_once 'includes/footer.php';
?>
