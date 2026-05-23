<?php
include_once '../config/db.php';
include_once '../includes/header.php';

// Access Control - Admin or Officer only
// if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'officer'])) {
//     header("Location: ../index.php");
//     exit;
// }

// Fetch Metrics
// 1. Total Citizens
$stmtCit = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'citizen'");
$total_citizens = $stmtCit->fetchColumn();

// 2. Active Events
$stmtAct = $pdo->query("SELECT COUNT(*) FROM citizen_events WHERE status != 'completed'");
$active_events = $stmtAct->fetchColumn();

// 3. Total Notifications Sent
$stmtNotif = $pdo->query("SELECT COUNT(*) FROM notifications");
$total_notifications = $stmtNotif->fetchColumn();

// 4. Overall Step Progress Percentage
$stmtProg = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM citizen_steps WHERE status = 'completed') * 100.0 / 
        NULLIF((SELECT COUNT(*) FROM citizen_steps), 0) as avg_progress
");
$avg_progress = round(floatval($stmtProg->fetchColumn()));

// Fetch recent active citizen events with details
$stmtCases = $pdo->query("
    SELECT ce.id as citizen_event_id, ce.status, ce.triggered_at,
           u.full_name, u.personal_number,
           le.title as event_title
    FROM citizen_events ce
    JOIN users u ON ce.user_id = u.id
    JOIN life_events le ON ce.event_id = le.id
    ORDER BY ce.triggered_at DESC
    LIMIT 5
");
$recent_cases = $stmtCases->fetchAll();
?>

    <!-- Admin Sidebar Navigation -->
    <?php include_once '../includes/admin-sidebar.php'; ?>

    <!-- Dashboard Content -->
    <div class="flex-grow p-6 md:p-8 space-y-6">

        <!-- Top Header section -->
        <div class="flex justify-between items-center flex-wrap gap-4 border-b border-slate-200 pb-4">
            <div>
                <h2 class="text-2xl md:text-3xl font-extrabold text-rksBlue">Përmbledhja e Platformës Proaktive</h2>
                <p class="text-xs text-slate-500 mt-1">Sondazhet e sistemit, menaxhimi i rregullave dhe trigerimi i ngjarjeve shtetërore.</p>
            </div>
            <div class="flex gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-rksBlue text-xs font-bold font-sans">
                    <span class="w-2 h-2 rounded-full bg-rksGold"></span> Kosovo Gov Cloud
                </span>
            </div>
        </div>

        <!-- Metrics Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <!-- Metric 1: Citizens -->
            <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm hover:shadow transition flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Qytetarë të Regjistruar</p>
                    <h3 class="text-2xl font-extrabold text-rksBlue font-sans"><?php echo $total_citizens; ?></h3>
                </div>
                <div class="bg-blue-50 text-rksBlue p-3 rounded-lg">
                    <i class="fa-solid fa-users text-lg"></i>
                </div>
            </div>

            <!-- Metric 2: Active events -->
            <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm hover:shadow transition flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Procedura Aktive</p>
                    <h3 class="text-2xl font-extrabold text-rksBlue font-sans"><?php echo $active_events; ?></h3>
                </div>
                <div class="bg-amber-50 text-amber-600 p-3 rounded-lg">
                    <i class="fa-solid fa-route text-lg"></i>
                </div>
            </div>

            <!-- Metric 3: Alerts Sent -->
            <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm hover:shadow transition flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Njoftime të Dërguara</p>
                    <h3 class="text-2xl font-extrabold text-rksBlue font-sans"><?php echo $total_notifications; ?></h3>
                </div>
                <div class="bg-indigo-50 text-indigo-600 p-3 rounded-lg">
                    <i class="fa-solid fa-paper-plane text-lg"></i>
                </div>
            </div>

            <!-- Metric 4: Avg Progress -->
            <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm hover:shadow transition flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Shkalla e Përfundimit</p>
                    <h3 class="text-2xl font-extrabold text-rksBlue font-sans"><?php echo $avg_progress; ?>%</h3>
                </div>
                <div class="bg-emerald-50 text-emerald-600 p-3 rounded-lg">
                    <i class="fa-solid fa-percent text-lg"></i>
                </div>
            </div>

        </div>

        <!-- Predictive Engine Simulator Card -->
        <div class="bg-slate-800 text-white rounded-2xl shadow-lg border border-slate-700 p-6 space-y-4">
            <div class="flex justify-between items-start flex-wrap gap-4">
                <div class="space-y-1">
                    <h3 class="font-bold text-rksGold text-lg flex items-center gap-2">
                        <i class="fa-solid fa-laptop-code"></i>
                        <span>Simulimi i Motorit të Trigerave të Ngjarjeve (Life-Event Engine)</span>
                    </h3>
                    <p class="text-xs text-slate-300">
                        Ky buton simulon ekzekutimin e një pune CRON (cron-job) shtetërore e cila skanon të dhënat dhe trigeron automatikisht procedurat proaktive dhe dërgon email-et/SMS.
                    </p>
                </div>
                <button id="runSimulationBtn" class="bg-rksGold hover:bg-rksGoldHover text-rksBlue font-extrabold text-xs py-2.5 px-5 rounded-lg shadow-md transition flex items-center gap-2">
                    <i class="fa-solid fa-play"></i> Ekzekuto Motorin Parashikues
                </button>
            </div>

            <!-- Terminal output placeholder -->
            <div class="space-y-2">
                <div class="flex justify-between items-center text-[10px] text-slate-400 uppercase tracking-wider px-2">
                    <span>Console Log Output</span>
                    <span class="inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-slate-500" id="consoleStatusDot"></span> <span id="consoleStatusText">GATI</span></span>
                </div>
                <!-- Console -->
                <div id="simulationConsole" class="border border-slate-700 bg-slate-950 p-4 rounded-lg min-h-[120px] max-h-[250px] overflow-y-auto font-mono text-xs text-slate-400 select-text flex flex-col justify-center items-center">
                    <i class="fa-solid fa-terminal text-2xl text-slate-600 mb-2"></i>
                    <p class="text-slate-500">Konsola pret ekzekutimin e motorit parashikues...</p>
                </div>
            </div>
        </div>

        <!-- Recent Actions & Cases Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="font-bold text-rksBlue text-lg">Ngjarjet e Fundit të Trigeruara (Rastet Aktive)</h3>
                <a href="citizens.php" class="text-rksBlue hover:underline text-xs font-bold">Shiko të Gjithë Qytetarët</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                            <th class="py-3 px-4">Qytetari</th>
                            <th class="py-3 px-4">Numri Personal</th>
                            <th class="py-3 px-4">Ngjarja e Trigeruar</th>
                            <th class="py-3 px-4">Statusi</th>
                            <th class="py-3 px-4">Koha e Trigerimit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($recent_cases)): ?>
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400 italic">Nuk ka raste të trigeruara ende. Ekzekutoni motorin më lart.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_cases as $c): 
                                $statusClass = 'bg-yellow-100 text-yellow-800';
                                $statusLabel = 'Në Progres';
                                if ($c['status'] === 'completed') {
                                    $statusClass = 'bg-green-100 text-green-800';
                                    $statusLabel = 'Kryer';
                                } elseif ($c['status'] === 'pending') {
                                    $statusClass = 'bg-slate-100 text-slate-800';
                                    $statusLabel = 'Pezull';
                                }
                            ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3.5 px-4 font-bold text-slate-800"><?php echo htmlspecialchars($c['full_name']); ?></td>
                                    <td class="py-3.5 px-4 font-sans"><?php echo htmlspecialchars($c['personal_number']); ?></td>
                                    <td class="py-3.5 px-4 font-semibold text-rksBlue"><?php echo htmlspecialchars($c['event_title']); ?></td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold <?php echo $statusClass; ?>">
                                            <?php echo $statusLabel; ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-sans text-slate-500"><?php echo formatDateAl($c['triggered_at']) . ' ' . date('H:i', strtotime($c['triggered_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

<!-- Simulation Execution Script -->
<script>
$(document).ready(function() {
    
    $('#runSimulationBtn').on('click', function() {
        const btn = $(this);
        const consoleEl = $('#simulationConsole');
        const statusText = $('#consoleStatusText');
        const statusDot = $('#consoleStatusDot');

        // Update states to Running
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Duke u ekzekutuar...');
        statusText.text('DUKE U EKZEKUTUAR');
        statusDot.removeClass('bg-slate-500 bg-green-500').addClass('bg-amber-500');
        consoleEl.html('<div class="text-slate-400 italic">Lidhja me motorin parashikues...</div>');

        // Make AJAX request to simulate-engine.php
        $.ajax({
            url: 'simulate-engine.php',
            type: 'GET',
            success: function(htmlResponse) {
                // Restore button state
                btn.prop('disabled', false).html('<i class="fa-solid fa-rotate"></i> Riekzekuto Motorin');
                
                // Update Console
                statusText.text('KRYER');
                statusDot.removeClass('bg-amber-500').addClass('bg-green-500');
                consoleEl.html(htmlResponse);
                
                // Speech notification
                speakText("Ekzekutimi i motorit proaktiv u krye me sukses.");
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="fa-solid fa-play"></i> Ekzekuto Motorin Parashikues');
                statusText.text('GABIM');
                statusDot.removeClass('bg-amber-500').addClass('bg-red-500');
                consoleEl.html('<div class="text-red-500 font-bold font-mono">GABIM: Lidhja me serverin dështoi.</div>');
                
                speakText("Gabim gjatë ekzekutimit të motorit proaktiv.");
            }
        });
    });

});
</script>

<?php
include_once '../includes/footer.php';
?>
