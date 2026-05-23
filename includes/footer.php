</main>

<!-- Footer -->
<footer class="bg-slate-900 text-slate-400 py-8 px-6 mt-12 border-t border-slate-800">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center gap-6">

        <!-- Left: Copyright and Seals -->
        <div class="space-y-2 text-center md:text-left">
            <div class="flex justify-center md:justify-start items-center gap-2">
                <img src="<?php echo $base_url; ?>includes/logo.png" alt="Logo"
                    class="h-16 w-16 text-rksGold transition group-hover:scale-105">
                <span class="font-extrabold text-sm text-white">REPUBLIKA E KOSOVËS</span>
            </div>
            <p class="text-[11px] leading-relaxed">
                Ministria e Punëve të Brendshme (MPB) & Agjencia e Shoqërisë së Informacionit (ASHI).
            </p>
            <p class="text-[10px] text-slate-600">
                &copy; <?php echo date('Y'); ?> e-Kosova Proaktive. Të gjitha të drejtat e rezervuara.
            </p>
        </div>

        <!-- Right: Real-time clock and System status -->
        <div
            class="flex items-center gap-4 bg-slate-800 p-4 rounded-xl border border-slate-700 w-full sm:w-auto justify-between sm:justify-start">
            <div class="space-y-1">
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Ora e Sistemit (Real-time)</p>
                <p id="liveClock" class="text-sm font-black text-rksGold font-mono">00:00:00</p>
            </div>
            <div class="h-8 w-px bg-slate-700"></div>
            <div class="space-y-0.5">
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Lidhja e Sigurtë</p>
                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-400 font-sans">
                    <i class="fa-solid fa-lock text-[8px]"></i> SSL ACTIVE
                </span>
            </div>
        </div>

    </div>
</footer>

<!-- Clockwork script for live clock -->
<script>
    function updateClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        document.getElementById('liveClock').innerText = `${hours}:${minutes}:${seconds}`;
    }
    setInterval(updateClock, 1000);
    updateClock(); // Initial run
</script>

<!-- Custom accessibility script -->
<script src="<?php echo $base_url; ?>assets/js/custom.js"></script>
<!-- Chatbot script -->
<script src="<?php echo $base_url; ?>assets/js/chatbot.js"></script>
</body>

</html>