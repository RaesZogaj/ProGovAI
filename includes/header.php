<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Global project root path
$base_url = "/junction4/";

// Date formatting helper for Albanian language
if (!function_exists('formatDateAl')) {
    function formatDateAl($dateStr) {
        if (!$dateStr) return "-";
        $months = [
            1 => 'Janar', 2 => 'Shkurt', 3 => 'Mars', 4 => 'Prill', 5 => 'Maj', 6 => 'Qershor',
            7 => 'Korrik', 8 => 'Gusht', 9 => 'Shtator', 10 => 'Tetor', 11 => 'Nëntor', 12 => 'Dhjetor'
        ];
        $time = strtotime($dateStr);
        $day = date('j', $time);
        $month = $months[intval(date('n', $time))];
        $year = date('Y', $time);
        return "{$day} {$month} {$year}";
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portali Proaktiv Shtetëror - Republika e Kosovës</title>
    
    <!-- Google Fonts: Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- JQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Tailwind Config for Theme Accents -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        rksBlue: '#0B2545',
                        rksBlueDark: '#071A30',
                        rksGold: '#FFC72C',
                        rksGoldHover: '#E0AE20',
                    }
                }
            }
        }
    </script>
    
    <!-- Custom CSS Styles -->
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/custom.css">
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/chatbot.css">
</head>
<body class="min-h-screen flex flex-col antialiased">

    <!-- Top Ribbon: Accessibility & Language Controls -->
    <div class="bg-slate-900 text-slate-300 py-2.5 px-4 text-xs border-b border-slate-800 shadow-sm flex flex-wrap justify-between items-center gap-3">
        <div class="flex items-center gap-3 flex-wrap">
            <button id="toggleSimplified" class="bg-slate-800 hover:bg-slate-700 text-white font-bold py-1 px-3 rounded flex items-center gap-1.5 transition">
                <i class="fa-solid fa-eye-low-vision text-rksGold"></i>
                <span id="toggleSimplifiedText">Aktivizo Pamjen e Thjeshtuar (Për Moshën e Vjetër)</span>
            </button>
        </div>
        <div class="flex items-center gap-3 font-semibold">
            <span class="text-rksGold uppercase font-sans tracking-wide">sq-AL</span>
            <span class="text-slate-600">|</span>
            <span class="text-slate-400">Mbështetja Zanore (TTS) Aktive</span>
        </div>
    </div>

    <!-- Official Header Brand Ribbon -->
    <header class="bg-rksBlue text-white shadow-md border-b-4 border-rksGold py-4 px-6">
        <div class="max-w-7xl mx-auto flex justify-between items-center flex-wrap gap-4">
            
            <!-- Logo & Title -->
            <a href="../index.php" class="flex items-center gap-3.5 group">
                <img src="<?php echo $base_url; ?>includes/logo.png" alt="Logo" class="h-16 w-16 text-rksGold transition group-hover:scale-105">
                <div>
                    <h1 class="text-lg md:text-xl font-black tracking-wide uppercase">e-Kosova Proaktive</h1>
                    <p class="text-[10px] text-rksGold uppercase font-bold tracking-widest">Shërbimet Parashikuese Qeveritare</p>
                </div>
            </a>

            <!-- User Menu / State -->
            <div class="flex items-center gap-3">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="text-right hidden md:block mr-2">
                        <p class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Mënyra: <?php echo ucfirst($_SESSION['role']); ?></p>
                        <p class="text-xs font-extrabold text-white"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                    </div>
                    <div class="h-8 w-0.5 bg-slate-700 hidden md:block"></div>
                    <?php 
                        $dash_link = $_SESSION['role'] === 'citizen' ? $base_url . 'citizen/dashboard.php' : $base_url . 'admin/dashboard.php';
                    ?>
                    <a href="<?php echo $dash_link; ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold py-2 px-4 rounded-lg text-xs shadow-md transition flex items-center gap-1.5">
                        <i class="fa-solid fa-chart-line"></i> Paneli Im
                    </a>
                    <a href="<?php echo $base_url; ?>logout.php" class="bg-rksGold hover:bg-rksGoldHover text-rksBlue font-extrabold py-2 px-4 rounded-lg text-xs shadow-md transition flex items-center gap-1.5">
                        <i class="fa-solid fa-right-from-bracket"></i> Dalja
                    </a>
                <?php else: ?>
                    <a href="login.php" class="bg-rksGold hover:bg-rksGoldHover text-rksBlue font-black py-2.5 px-5 rounded-lg text-xs shadow-md transition-all hover:scale-105 flex items-center gap-1.5 animate-pulse-glow">
                        <i class="fa-solid fa-fingerprint text-sm"></i> Kyçu në Portal
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </header>

    <!-- Main Container -->
    <?php 
    $is_admin_layout = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);
    if ($is_admin_layout): 
    ?>
        <main class="flex-grow w-full flex flex-col md:flex-row min-h-screen p-0 m-0 bg-slate-50">
    <?php else: ?>
        <main class="flex-grow max-w-7xl w-full mx-auto p-4 md:p-6 lg:p-8">
    <?php endif; ?>
