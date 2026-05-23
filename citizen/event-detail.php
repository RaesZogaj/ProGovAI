<?php
include_once '../config/db.php';
include_once '../includes/header.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$citizen_event_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$citizen_event_id) {
    header("Location: dashboard.php");
    exit;
}

// Fetch event details and verify it belongs to current user
$stmt = $pdo->prepare("
    SELECT ce.id as citizen_event_id, ce.status as event_status, ce.triggered_at,
           le.id as event_id, le.title as event_title, le.description as event_description
    FROM citizen_events ce
    JOIN life_events le ON ce.event_id = le.id
    WHERE ce.id = ? AND ce.user_id = ?
");
$stmt->execute([$citizen_event_id, $user_id]);
$event = $stmt->fetch();

if (!$event) {
    // Event not found or doesn't belong to logged-in user
    header("Location: dashboard.php");
    exit;
}

// Fetch steps for this citizen event
$stmtSteps = $pdo->prepare("
    SELECT cs.id as citizen_step_id, cs.status as step_status, 
           as.title as step_title, as.description as step_description, 
           as.responsible_institution, as.external_link, as.step_order
    FROM citizen_steps cs
    JOIN action_steps `as` ON cs.step_id = as.id
    WHERE cs.citizen_event_id = ?
    ORDER BY as.step_order ASC
");
$stmtSteps->execute([$citizen_event_id]);
$steps = $stmtSteps->fetchAll();

// Calculate percentage completed
$totalSteps = count($steps);
$completedSteps = 0;
foreach ($steps as $st) {
    if ($st['step_status'] === 'completed') {
        $completedSteps++;
    }
}
$percent = $totalSteps > 0 ? round(($completedSteps / $totalSteps) * 100) : 0;
?>

<!-- Detail Container -->
<div class="space-y-6">

    <!-- Breadcrumb -->
    <nav class="flex text-xs md:text-sm text-slate-500 font-medium">
        <a href="dashboard.php" class="hover:text-rksBlue flex items-center gap-1">
            <i class="fa-solid fa-house"></i> Dashboard
        </a>
        <span class="mx-2 text-slate-400">/</span>
        <span class="text-rksBlue font-bold">Udhëzuesi i Detajuar</span>
    </nav>

    <!-- Event Title Card -->
    <div class="bg-white rounded-2xl shadow-md border border-slate-100 p-6 md:p-8 space-y-4 relative overflow-hidden">
        <div class="absolute right-0 top-0 w-24 h-24 bg-rksGold/10 rounded-bl-full flex items-center justify-center">
            <i class="fa-solid fa-route text-rksGold text-3xl mr-[-10px] mt-[-10px]"></i>
        </div>
        
        <div class="space-y-2 max-w-3xl">
            <span class="inline-block bg-rksBlue/10 text-rksBlue font-bold text-xs uppercase tracking-wider px-3 py-1 rounded-full">
                Udhëzues i Ndihmës së Shpejtë
            </span>
            <h2 class="text-2xl md:text-3xl font-extrabold text-rksBlue leading-tight" id="eventTitle">
                <?php echo htmlspecialchars($event['event_title']); ?>
            </h2>
            <p class="text-slate-600 text-sm md:text-base leading-relaxed" id="eventDesc">
                <?php echo htmlspecialchars($event['event_description']); ?>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button class="btn-tts bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2 px-4 rounded-lg text-xs flex items-center gap-1.5 transition" data-target="eventDesc">
                <i class="fa-solid fa-ear-listen text-rksBlue"></i> Dëgjo Udhëzimin e Plotë
            </button>
            <span class="text-xs text-slate-400 font-semibold font-sans">
                Detektuar më: <?php echo formatDateAl($event['triggered_at']); ?>
            </span>
        </div>
    </div>

    <!-- Main Checklist Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Checklist Steps (Left 2 columns) -->
        <div class="lg:col-span-2 space-y-6">
            
            <div class="bg-white rounded-2xl shadow-md border border-slate-100 p-6 space-y-6">
                
                <!-- Dynamic Progress bar at top of checklist -->
                <div class="space-y-2 border-b border-slate-100 pb-4">
                    <div class="flex justify-between items-center text-sm font-bold">
                        <span class="text-rksBlue font-extrabold">Hapat e Përfunduar</span>
                        <span id="percentLabel" class="text-rksBlue font-sans"><?php echo $percent; ?>% (<?php echo $completedSteps; ?> / <?php echo $totalSteps; ?>)</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-4 overflow-hidden border border-slate-200">
                        <div id="progressBar" class="bg-rksBlue h-full rounded-full transition-all duration-500" style="width: <?php echo $percent; ?>%"></div>
                    </div>
                </div>

                <!-- Step Checklist -->
                <div class="space-y-6">
                    <?php if (empty($steps)): ?>
                        <p class="text-sm text-slate-400 text-center py-4">Nuk ka hapa të regjistruar për këtë ngjarje.</p>
                    <?php else: ?>
                        <?php foreach ($steps as $st): 
                            $isCompleted = ($st['step_status'] === 'completed');
                        ?>
                            <div class="step-card flex gap-4 p-4 rounded-xl border transition duration-200 <?php echo $isCompleted ? 'bg-emerald-50/50 border-emerald-200' : 'bg-slate-50 border-slate-200'; ?>" data-step-id="<?php echo $st['citizen_step_id']; ?>">
                                
                                <!-- Checkbox / Indicator -->
                                <div class="pt-1">
                                    <label class="relative flex items-center justify-center cursor-pointer">
                                        <input type="checkbox" class="step-checkbox sr-only" data-id="<?php echo $st['citizen_step_id']; ?>" <?php echo $isCompleted ? 'checked' : ''; ?>>
                                        <div class="checkbox-box w-7 h-7 rounded-lg border-2 flex items-center justify-center transition-all <?php echo $isCompleted ? 'bg-rksBlue border-rksBlue text-white scale-110' : 'bg-white border-slate-300 text-transparent'; ?>">
                                            <i class="fa-solid fa-check text-sm"></i>
                                        </div>
                                    </label>
                                </div>

                                <!-- Step content -->
                                <div class="flex-grow space-y-2">
                                    <div class="flex justify-between items-start gap-2 flex-wrap">
                                        <h3 class="font-extrabold text-sm md:text-base text-rksBlue <?php echo $isCompleted ? 'line-through text-slate-500' : ''; ?>" id="step-title-<?php echo $st['citizen_step_id']; ?>">
                                            <?php echo $st['step_order']; ?>. <?php echo htmlspecialchars($st['step_title']); ?>
                                        </h3>
                                        <span class="bg-slate-200/80 text-slate-700 text-[10px] font-bold px-2 py-0.5 rounded font-sans uppercase">
                                            <?php echo htmlspecialchars($st['responsible_institution']); ?>
                                        </span>
                                    </div>
                                    
                                    <p class="text-slate-600 text-xs md:text-sm leading-relaxed <?php echo $isCompleted ? 'text-slate-400' : ''; ?>" id="step-desc-<?php echo $st['citizen_step_id']; ?>">
                                        <?php echo htmlspecialchars($st['step_description']); ?>
                                    </p>

                                    <!-- Action options (links / TTS) -->
                                    <div class="flex flex-wrap items-center gap-3 pt-1">
                                        <button class="btn-tts text-slate-500 hover:text-rksBlue text-[11px] font-bold flex items-center gap-1" data-target="step-desc-<?php echo $st['citizen_step_id']; ?>">
                                            <i class="fa-solid fa-ear-listen text-rksGold"></i> Lexo Hapin
                                        </button>
                                        
                                        <?php if (!empty($st['external_link'])): ?>
                                            <a href="<?php echo htmlspecialchars($st['external_link']); ?>" target="_blank" class="bg-rksBlue hover:bg-rksBlueDark text-white text-[11px] font-bold px-3 py-1 rounded-md transition inline-flex items-center gap-1">
                                                <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i> Kryej në e-Kosova / ARC
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>

            <!-- Congratulation Banner (Shown only when 100% completed) -->
            <div id="congratsBanner" class="bg-gradient-to-r from-emerald-500 to-teal-600 rounded-2xl p-6 text-white text-center shadow-lg border-2 border-emerald-400 <?php echo $percent == 100 ? '' : 'hidden'; ?>">
                <i class="fa-solid fa-circle-check text-4xl mb-3 text-rksGold animate-bounce"></i>
                <h4 class="font-extrabold text-xl mb-1">Procedura u krye me sukses!</h4>
                <p class="text-xs md:text-sm text-emerald-100 max-w-lg mx-auto">
                    Urime! Ju keni kryer të gjithë hapat e paraparë për këtë ngjarje jetësore. Shteti ju falënderon për përgjegjshmërinë tuaj administrative.
                </p>
                <a href="dashboard.php" class="inline-block mt-4 bg-white text-emerald-700 font-extrabold text-xs py-2 px-6 rounded-lg shadow-md hover:bg-emerald-50 transition">
                    Kthehu në Dashboard
                </a>
            </div>

        </div>

        <!-- Help Info Card (Right Column) -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-md border border-slate-100 p-6 space-y-4">
                <h4 class="font-bold text-rksBlue text-lg flex items-center gap-2">
                    <i class="fa-solid fa-circle-info text-rksGold"></i>
                    <span>Si funksionon kjo?</span>
                </h4>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Kur kryeni njërin nga hapat fizikisht ose përmes platformave të tjera shtetërore, thjesht klikoni mbi kutinë e kontrollit për ta shënuar si <strong>"E kryer"</strong>.
                </p>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Sistemi automatikisht sinkronizon progresin tuaj dhe do të përditësojë databazën shtetërore proaktive, duke ju hequr nga lista e personave që kanë obligime të papërfunduara.
                </p>
                <hr class="border-slate-100">
                <p class="text-[11px] text-slate-400">
                    <i class="fa-solid fa-user-lock mr-1 text-slate-400"></i> Informacionet tuaja mbrohen sipas ligjeve për mbrojtjen e të dhënave personale në Republikën e Kosovës.
                </p>
            </div>

            <!-- Institution details -->
            <div class="bg-gradient-to-br from-slate-800 to-rksBlue text-white rounded-2xl shadow-md p-6 space-y-4 border-b-4 border-rksGold">
                <h4 class="font-bold text-rksGold text-base">Asistencë Direkt</h4>
                <p class="text-xs text-slate-300 leading-relaxed">
                    Nëse ndonjë hap nuk po procedohet dot, mund të kontaktoni Agjencinë e Regjistrimit Civil për këtë ngjarje:
                </p>
                <div class="text-xs space-y-2 text-slate-300">
                    <p><i class="fa-solid fa-phone mr-1 text-rksGold"></i> Tel: +383 38 200 19 000</p>
                    <p><i class="fa-solid fa-location-dot mr-1 text-rksGold"></i> Rr. Luan Haradinaj, Prishtinë</p>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- JQuery interaction logic for checkmarks -->
<script>
$(document).ready(function() {
    
    // Checkbox toggling handler
    $('.step-checkbox').on('change', function() {
        const checkbox = $(this);
        const stepId = checkbox.attr('data-id');
        const isChecked = checkbox.is(':checked');
        const statusVal = isChecked ? 'completed' : 'pending';
        const card = checkbox.closest('.step-card');
        const title = card.find('h3');
        const desc = card.find('p');

        // Apply temporary disabling to prevent multiple clicks
        checkbox.prop('disabled', true);

        // AJAX POST request to backend API
        $.ajax({
            url: '../api/update-step.php',
            type: 'POST',
            data: {
                citizen_step_id: stepId,
                status: statusVal,
                citizen_event_id: <?php echo $citizen_event_id; ?>
            },
            dataType: 'json',
            success: function(response) {
                checkbox.prop('disabled', false);

                if (response.success) {
                    // Update classes dynamically
                    if (isChecked) {
                        card.removeClass('bg-slate-50 border-slate-200').addClass('bg-emerald-50/50 border-emerald-200');
                        title.addClass('line-through text-slate-500');
                        desc.addClass('text-slate-400');
                        card.find('.checkbox-box').removeClass('bg-white border-slate-300 text-transparent').addClass('bg-rksBlue border-rksBlue text-white scale-110');
                        
                        // Voice trigger
                        speakText("Hapi u shënua si i përfunduar.");
                    } else {
                        card.removeClass('bg-emerald-50/50 border-emerald-200').addClass('bg-slate-50 border-slate-200');
                        title.removeClass('line-through text-slate-500');
                        desc.removeClass('text-slate-400');
                        card.find('.checkbox-box').removeClass('bg-rksBlue border-rksBlue text-white scale-110').addClass('bg-white border-slate-300 text-transparent');
                        
                        speakText("Hapi u kthye në pritje.");
                    }

                    // Update progress bar
                    $('#percentLabel').text(response.percent + '% (' + response.completed + ' / ' + response.total + ')');
                    $('#progressBar').css('width', response.percent + '%');

                    // Handle congrats banner toggle
                    if (response.percent == 100) {
                        $('#congratsBanner').slideDown();
                        speakText("Urime! Keni përfunduar të gjithë hapat e kësaj procedure.");
                    } else {
                        $('#congratsBanner').slideUp();
                    }
                } else {
                    alert('Gabim: ' + response.message);
                    checkbox.prop('checked', !isChecked); // revert checkbox
                }
            },
            error: function() {
                checkbox.prop('disabled', false);
                alert('Nuk u arrit lidhja me serverin. Ju lutem provoni përsëri.');
                checkbox.prop('checked', !isChecked); // revert checkbox
            }
        });
    });

});
</script>

<?php
include_once '../includes/footer.php';
?>
