<?php
// Active page detection helper
$current_page = basename($_SERVER['PHP_SELF']);
$base_admin_url = "/junction4/admin/";
?>
<aside class="w-full md:w-64 bg-slate-900 text-white flex-shrink-0 border-r border-slate-800 shadow-md">
    
    <!-- Title / Seal -->
    <div class="p-6 border-b border-slate-800 flex items-center gap-3">
                       <img src="<?php echo $base_url; ?>includes/logo.png" alt="Logo" class="h-16 w-16 text-rksGold transition group-hover:scale-105">
        <div>
            <h2 class="font-extrabold text-sm tracking-wide">Paneli i Zyrtarit</h2>
            <p class="text-[10px] text-rksGold uppercase font-semibold">Proactive RKS-Gov</p>
        </div>
    </div>

    <!-- Navigation links -->
    <nav class="p-4 space-y-1">
        
        <!-- Dashboard Link -->
        <a href="<?php echo $base_admin_url; ?>dashboard.php" class="flex items-center gap-3 py-2.5 px-4 rounded-lg text-sm font-semibold transition <?php echo $current_page == 'dashboard.php' ? 'bg-rksBlue text-white border-l-4 border-rksGold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <i class="fa-solid fa-chart-line text-xs w-4"></i>
            <span>Dashboard / Analitika</span>
        </a>

        <!-- Citizens Link -->
        <a href="<?php echo $base_admin_url; ?>citizens.php" class="flex items-center gap-3 py-2.5 px-4 rounded-lg text-sm font-semibold transition <?php echo $current_page == 'citizens.php' ? 'bg-rksBlue text-white border-l-4 border-rksGold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <i class="fa-solid fa-users text-xs w-4"></i>
            <span>Menaxho Qytetarët</span>
        </a>

        <!-- Users & Roles Link -->
        <a href="<?php echo $base_admin_url; ?>users.php" class="flex items-center gap-3 py-2.5 px-4 rounded-lg text-sm font-semibold transition <?php echo $current_page == 'users.php' ? 'bg-rksBlue text-white border-l-4 border-rksGold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <i class="fa-solid fa-user-shield text-xs w-4"></i>
            <span>Menaxhimi i Roleve</span>
        </a>

        <!-- Life Events Rules CRUD Link -->
        <a href="<?php echo $base_admin_url; ?>life-events.php" class="flex items-center gap-3 py-2.5 px-4 rounded-lg text-sm font-semibold transition <?php echo $current_page == 'life-events.php' ? 'bg-rksBlue text-white border-l-4 border-rksGold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <i class="fa-solid fa-calendar-check text-xs w-4"></i>
            <span>Rregullat & Trigerat</span>
        </a>

        <!-- Sent Logs & Custom Mail Link -->
        <a href="<?php echo $base_admin_url; ?>notifications.php" class="flex items-center gap-3 py-2.5 px-4 rounded-lg text-sm font-semibold transition <?php echo $current_page == 'notifications.php' ? 'bg-rksBlue text-white border-l-4 border-rksGold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <i class="fa-solid fa-paper-plane text-xs w-4"></i>
            <span>Dërgimi i Email/SMS</span>
        </a>

        <!-- Emergency Simulation Link -->
        <a href="<?php echo $base_admin_url; ?>emergencies.php" class="flex items-center gap-3 py-2.5 px-4 rounded-lg text-sm font-semibold transition <?php echo $current_page == 'emergencies.php' ? 'bg-rksBlue text-white border-l-4 border-rksGold' : 'text-slate-400 hover:bg-slate-800 hover:text-white'; ?>">
            <i class="fa-solid fa-triangle-exclamation text-xs w-4"></i>
            <span>Alarme & Emergjenca</span>
        </a>

    </nav>

    <!-- Info Box -->
    <div class="p-6 m-4 bg-slate-800 rounded-lg border border-slate-700 text-center text-xs space-y-2 mt-12 hidden md:block">
        <i class="fa-solid fa-server text-rksGold text-xl"></i>
        <h4 class="font-bold">Statusi i Motorit</h4>
        <p class="text-[10px] text-slate-400">Prediktori i ngjarjeve është i lidhur dhe aktiv.</p>
        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 font-bold font-sans">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> ONLINE
        </span>
    </div>

</aside>
