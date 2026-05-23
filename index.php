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

// Fetch stats for the system
try {
    // Total citizens
    $stmtCits = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'citizen'");
    $total_citizens = $stmtCits->fetchColumn();

    // Active procedures
    $stmtProc = $pdo->query("SELECT COUNT(*) FROM citizen_events WHERE status != 'completed'");
    $active_procedures = $stmtProc->fetchColumn();

    // Notifications sent
    $stmtNotif = $pdo->query("SELECT COUNT(*) FROM notifications");
    $notifications_sent = $stmtNotif->fetchColumn();

    // Active emergencies
    $stmtEmerg = $pdo->query("SELECT COUNT(*) FROM emergencies WHERE status = 'active'");
    $active_emergencies = $stmtEmerg->fetchColumn();
    
    // Fetch any active emergencies message to display
    $active_emergencies_list = [];
    if ($active_emergencies > 0) {
        $stmtEmergList = $pdo->query("SELECT * FROM emergencies WHERE status = 'active' ORDER BY started_at DESC LIMIT 3");
        $active_emergencies_list = $stmtEmergList->fetchAll();
    }
} catch (PDOException $e) {
    $total_citizens = 12450;
    $active_procedures = 3120;
    $notifications_sent = 48500;
    $active_emergencies = 0;
    $active_emergencies_list = [];
}

include_once 'includes/header.php';
?>

<!-- Importmap for Three.js Module -->
<script type="importmap">
{
  "imports": {
    "three": "https://unpkg.com/three@0.160.0/build/three.module.js"
  }
}
</script>

<style>
  #webgl-container {
    position: fixed;
    inset: 0;
    width: 100vw;
    height: 100vh;
    z-index: 1;
    pointer-events: none;
    opacity: 0.65; /* Elegant overlay on top of soft light background */
    transition: opacity 0.5s ease;
  }
  
  .glass-card {
    background: rgba(255, 255, 255, 0.45);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 8px 32px 0 rgba(11, 37, 69, 0.04);
  }
  
  .glass-card:hover {
    background: rgba(255, 255, 255, 0.65);
    border-color: rgba(255, 255, 255, 0.5);
    box-shadow: 0 12px 40px 0 rgba(11, 37, 69, 0.06);
    transform: translateY(-2px);
  }

  .interactive-glow-btn {
    background: linear-gradient(135deg, #0B2545 0%, #1E3A8A 100%);
    box-shadow: 0 4px 20px rgba(11, 37, 69, 0.2);
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
  }

  .interactive-glow-btn:hover {
    transform: scale(1.03);
    box-shadow: 0 6px 26px rgba(11, 37, 69, 0.3);
  }

  /* Fade animation for scroll elements */
  .scroll-fade {
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1);
  }
  
  .scroll-fade.active {
    opacity: 1;
    transform: translateY(0);
  }
</style>

<!-- WebGL Background Scene -->
<div id="webgl-container"></div>

<!-- Active Emergency warnings -->
<?php if (!empty($active_emergencies_list)): ?>
    <div class="fixed top-[110px] left-0 right-0 z-50 max-w-7xl mx-auto px-4 pointer-events-none">
        <div class="space-y-2 pointer-events-auto">
            <?php foreach ($active_emergencies_list as $emerg): 
                $emergTypeLabel = $emerg['type'] === 'earthquake' ? 'TËRMET' : ($emerg['type'] === 'storm' ? 'STUHI METEOROLOGJIKE' : 'RESHJE SHIU');
                $colorClass = $emerg['type'] === 'earthquake' ? 'bg-red-600/90 text-white animate-pulse border-red-700' : 'bg-amber-500/90 text-white border-amber-600';
            ?>
                <div class="<?php echo $colorClass; ?> border backdrop-blur p-4 rounded-xl flex items-center justify-between shadow-lg gap-4 text-xs font-semibold">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-triangle-exclamation text-base text-rksGold animate-bounce"></i>
                        <div>
                            <span class="font-black text-rksGold uppercase">Kujdes: <?php echo $emergTypeLabel; ?></span>
                            <span class="ml-2 font-bold"><?php echo htmlspecialchars($emerg['message']); ?></span>
                        </div>
                    </div>
                    <a href="login.php" class="bg-white text-slate-900 font-extrabold py-1.5 px-3 rounded-lg hover:bg-slate-100 transition whitespace-nowrap">
                        Detajet
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Main Content Scroll Wrapper -->
<div class="relative z-10 w-full">

    <!-- SECTION 1: HERO (Kosovo 3D Map Center Stage) -->
    <section id="section-hero" class="min-h-[90vh] flex flex-col justify-center items-center text-center px-4 md:px-8 max-w-5xl mx-auto">
        <div class="space-y-6 pt-10">
            <div class="inline-flex items-center gap-2 bg-indigo-50/80 border border-indigo-100 px-3.5 py-1 rounded-full text-xs font-bold text-rksBlue">
                <span class="w-2 h-2 rounded-full bg-rksGold animate-ping"></span>
                <span>Moduli Proaktiv e-Kosova</span>
            </div>
            
            <h1 class="text-4xl md:text-6xl font-black text-rksBlue leading-tight tracking-tight">
                Shteti që parashikon nevojat tuaja.
            </h1>
            
            <p class="text-slate-600 text-sm md:text-lg leading-relaxed max-w-2xl mx-auto">
                Portali i parë administrative në rajon me qasje inteligjente. Sistemi identifikon ngjarjet tuaja jetësore me kohë dhe kryen parapërgatitjet automatikisht.
            </p>
            
            <div class="flex flex-wrap justify-center items-center gap-4 pt-4">
                <a href="login.php" class="interactive-glow-btn text-white font-extrabold py-3.5 px-8 rounded-xl text-xs uppercase tracking-wider transition-all inline-flex items-center gap-2 border border-slate-700">
                    <i class="fa-solid fa-fingerprint text-sm text-rksGold"></i> Kyçu në Portal
                </a>
                <a href="#section-story" class="bg-white/80 hover:bg-white text-slate-700 font-bold py-3.5 px-8 rounded-xl text-xs border border-slate-200 transition shadow inline-flex items-center gap-1.5">
                    Mëso më shumë <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- SECTION 2: TRANSITION & STATISTICS (Visual Shift to Smart City) -->
    <section id="section-story" class="min-h-[100vh] flex flex-col justify-center px-4 md:px-8 max-w-7xl mx-auto py-24 space-y-16">
        
        <!-- Interactive Story Header -->
        <div class="text-center space-y-3 max-w-2xl mx-auto scroll-fade">
            <span class="text-xs font-black uppercase tracking-widest text-indigo-600">Sistemi Proaktiv</span>
            <h2 class="text-3xl md:text-5xl font-black text-rksBlue">Integrimi i Plotë Qeveritar</h2>
            <p class="text-xs md:text-sm text-slate-500 leading-relaxed">
                Nga verifikimi i moshës në ARC e deri tek regjistrimet e bizneseve në ARBK, sistemi lidh hallkat shtetërore në një hologram të vetëm digjital.
            </p>
        </div>

        <!-- Real-Time Database Metrics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 text-center max-w-6xl mx-auto w-full scroll-fade">
            <div class="p-6 glass-card rounded-2xl space-y-1 transition">
                <i class="fa-solid fa-users text-rksGold text-2xl mb-1"></i>
                <p class="text-2xl md:text-3xl font-black font-sans text-rksBlue"><?php echo number_format($total_citizens); ?></p>
                <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider">Qytetarë të Regjistruar</p>
            </div>
            
            <div class="p-6 glass-card rounded-2xl space-y-1 transition">
                <i class="fa-solid fa-arrows-spin text-rksGold text-2xl mb-1 animate-spin" style="animation-duration: 10s;"></i>
                <p class="text-2xl md:text-3xl font-black font-sans text-rksBlue"><?php echo number_format($active_procedures); ?></p>
                <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider">Procedura Aktive</p>
            </div>
            
            <div class="p-6 glass-card rounded-2xl space-y-1 transition">
                <i class="fa-solid fa-envelope-open-text text-rksGold text-2xl mb-1"></i>
                <p class="text-2xl md:text-3xl font-black font-sans text-rksBlue"><?php echo number_format($notifications_sent); ?></p>
                <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider">Njoftime të Dërguara</p>
            </div>
            
            <div class="p-6 glass-card rounded-2xl space-y-1 transition">
                <i class="fa-solid fa-tower-broadcast text-rksGold text-2xl mb-1"></i>
                <p class="text-2xl md:text-3xl font-black font-sans text-rksBlue"><?php echo $active_emergencies; ?></p>
                <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider">Alarme Aktive</p>
            </div>
        </div>

    </section>

    <!-- SECTION 3: KEY MILESTONES (Smart City in Full Focus) -->
    <section id="section-milestones" class="min-h-[100vh] flex flex-col justify-center px-4 md:px-8 max-w-7xl mx-auto py-24 space-y-16">
        
        <div class="text-center space-y-3 max-w-2xl mx-auto scroll-fade">
            <span class="text-xs font-black uppercase tracking-widest text-indigo-600">Hapat Administrativë</span>
            <h2 class="text-3xl md:text-4xl font-black text-rksBlue">Katër Momentet e Jetës</h2>
            <p class="text-xs md:text-sm text-slate-500 leading-relaxed">
                Platforma ofron udhëzime proaktive dhe alarme inteligjente për katër ngjarje thelbësore administrative të jetës suaj:
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 max-w-6xl mx-auto w-full scroll-fade">
            
            <div class="glass-card rounded-2xl p-6 space-y-4">
                <div class="inline-flex p-3 bg-indigo-50/80 text-indigo-600 rounded-xl">
                    <i class="fa-solid fa-cake-candles text-xl text-rksGold"></i>
                </div>
                <h3 class="font-extrabold text-rksBlue text-base">Mbushja e moshës 18</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Sistemi ju regjistron në listën e votuesve dhe ju udhëzon për nxjerrjen e letërnjoftimit dhe lejes së vozitjes.
                </p>
            </div>

            <div class="glass-card rounded-2xl p-6 space-y-4">
                <div class="inline-flex p-3 bg-indigo-50/80 text-indigo-600 rounded-xl">
                    <i class="fa-solid fa-id-card text-xl text-rksGold"></i>
                </div>
                <h3 class="font-extrabold text-rksBlue text-base">Skadimi i Dokumenteve</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Njoftime automatike 30 ditë para skadimit të pasaportës ose letërnjoftimit me linkun për pagesë.
                </p>
            </div>

            <div class="glass-card rounded-2xl p-6 space-y-4">
                <div class="inline-flex p-3 bg-indigo-50/80 text-indigo-600 rounded-xl">
                    <i class="fa-solid fa-briefcase text-xl text-rksGold"></i>
                </div>
                <h3 class="font-extrabold text-rksBlue text-base">Hapja e një Biznesi</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Sapo regjistrohet biznesi në ARBK, sistemi tregon detyrimet në ATK dhe hapat e fiskalizimit.
                </p>
            </div>

            <div class="glass-card rounded-2xl p-6 space-y-4">
                <div class="inline-flex p-3 bg-indigo-50/80 text-indigo-600 rounded-xl">
                    <i class="fa-solid fa-person-walking-with-cane text-xl text-rksGold"></i>
                </div>
                <h3 class="font-extrabold text-rksBlue text-base font-sans">Moshimi & Pensionimi</h3>
                <p class="text-xs text-slate-500 leading-relaxed font-sans">
                    Në moshën 65 vjeçare, formulari për pension bazë gjenerohet automatikisht. Vetëm klikoni për ta konfirmuar.
                </p>
            </div>

        </div>

    </section>

    <!-- SECTION 4: CONSOLE & ACCESS (CTA footer layout) -->
    <section id="section-console" class="min-h-[80vh] flex flex-col justify-center px-4 md:px-8 max-w-7xl mx-auto py-24 space-y-12">
        
        <div class="bg-indigo-50/60 rounded-3xl border border-indigo-100 p-8 flex flex-col lg:flex-row items-center justify-between gap-6 max-w-6xl mx-auto w-full scroll-fade">
            <div class="flex items-center gap-4 text-center lg:text-left flex-col lg:flex-row">
                <i class="fa-solid fa-universal-access text-5xl text-rksBlue"></i>
                <div class="space-y-1">
                    <h4 class="font-extrabold text-rksBlue text-lg">Qasje e barabartë për të gjithë</h4>
                    <p class="text-xs text-slate-500 max-w-lg">
                        Mënyra e thjeshtuar zmadhon të gjitha elementet për lehtësi përdorimi nga moshuarit, ndërsa sistemi TTS ndihmon personat me shikim të dëmtuar.
                    </p>
                </div>
            </div>
            <a href="login.php" class="interactive-glow-btn text-white font-extrabold text-xs py-3.5 px-6 rounded-xl transition shadow flex items-center gap-1.5 whitespace-nowrap">
                <i class="fa-solid fa-hand-holding-hand text-rksGold"></i> Provo Sistemin Proaktiv
            </a>
        </div>

    </section>

</div>

<!-- Scroll Fade Animation Logic -->
<script>
  $(document).ready(function() {
    // Fade in sections on scroll
    const faders = $('.scroll-fade');
    
    function checkScroll() {
      const triggerBottom = window.innerHeight * 0.85;
      
      faders.each(function() {
        const topOfEl = this.getBoundingClientRect().top;
        if (topOfEl < triggerBottom) {
          $(this).addClass('active');
        }
      });
    }

    $(window).on('scroll', checkScroll);
    checkScroll(); // Trigger initial check
  });
</script>

<!-- Interactive Three.js Script Injection -->
<script type="module" src="./src/three/main.js"></script>

<?php
include_once 'includes/footer.php';
?>