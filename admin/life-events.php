<?php
include_once '../config/db.php';
include_once '../includes/header.php';

// Access Control - Admin or Officer only
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'officer'])) {
    header("Location: ../login.php");
    exit;
}

$success_msg = "";
$error_msg = "";

// Selected Event for step viewing / editing (default to first event)
$selected_event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 1;

// 1. Handle Updating Trigger Rules
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_event') {
    $event_id = intval($_POST['event_id']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $trigger_value = intval($_POST['trigger_value']);
    $status = $_POST['status'] === 'active' ? 'active' : 'inactive';

    if (empty($title) || empty($description)) {
        $error_msg = "Titulli dhe Përshkrimi nuk mund të jenë të zbrazët.";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE life_events 
                SET title = ?, description = ?, trigger_value = ?, status = ? 
                WHERE id = ?
            ");
            $stmt->execute([$title, $description, $trigger_value, $status, $event_id]);
            $success_msg = "Rregullat e ngjarjes u përditësuan me sukses!";
        } catch (PDOException $e) {
            $error_msg = "Gabim gjatë përditësimit: " . $e->getMessage();
        }
    }
}

// 2. Handle Adding New Action Step
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_step') {
    $event_id = intval($_POST['event_id']);
    $step_order = intval($_POST['step_order']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $responsible_institution = trim($_POST['responsible_institution']);
    $external_link = trim($_POST['external_link']);

    if (empty($title) || empty($description) || empty($responsible_institution)) {
        $error_msg = "Titulli, përshkrimi dhe institucioni janë fusha të obligueshme.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO action_steps (event_id, step_order, title, description, responsible_institution, external_link)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$event_id, $step_order, $title, $description, $responsible_institution, !empty($external_link) ? $external_link : null]);
            $success_msg = "Hapi i ri administrativ u shtua me sukses!";
        } catch (PDOException $e) {
            $error_msg = "Gabim gjatë shtimit të hapit: " . $e->getMessage();
        }
    }
}

// 3. Handle Deleting Action Step
if (isset($_GET['delete_step_id'])) {
    $delete_step_id = intval($_GET['delete_step_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM action_steps WHERE id = ?");
        $stmt->execute([$delete_step_id]);
        $success_msg = "Hapi administrativ u fshi me sukses.";
    } catch (PDOException $e) {
        $error_msg = "Gabim gjatë fshirjes së hapit: " . $e->getMessage();
    }
}

// Fetch all events
$stmtEvents = $pdo->query("SELECT * FROM life_events ORDER BY id ASC");
$all_events = $stmtEvents->fetchAll();

// Fetch details of selected event
$stmtSel = $pdo->prepare("SELECT * FROM life_events WHERE id = ?");
$stmtSel->execute([$selected_event_id]);
$selected_event = $stmtSel->fetch();

if (!$selected_event && !empty($all_events)) {
    $selected_event = $all_events[0];
    $selected_event_id = $selected_event['id'];
}

// Fetch action steps for selected event
$stmtSteps = $pdo->prepare("SELECT * FROM action_steps WHERE event_id = ? ORDER BY step_order ASC");
$stmtSteps->execute([$selected_event_id]);
$steps = $stmtSteps->fetchAll();
?>

    <!-- Sidebar -->
    <?php include_once '../includes/admin-sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-grow p-6 md:p-8 space-y-6">

        <!-- Top Header section -->
        <div class="border-b border-slate-200 pb-4">
            <h2 class="text-2xl md:text-3xl font-extrabold text-rksBlue">Menaxhimi i Rregullave dhe Trigerave</h2>
            <p class="text-xs text-slate-500 mt-1">Konfiguroni pragjet e vjetërsisë, datat e skadimit dhe hapat administrativë për secilën ngjarje.</p>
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

        <!-- Horizontal Events Selector -->
        <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
            <?php foreach ($all_events as $ev): 
                $isActive = ($ev['id'] === $selected_event_id);
            ?>
                <a href="?event_id=<?php echo $ev['id']; ?>" class="py-2 px-4 rounded-lg text-xs font-extrabold transition shadow-sm border <?php echo $isActive ? 'bg-rksBlue text-white border-rksBlue' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200'; ?>">
                    <?php echo htmlspecialchars($ev['title']); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Two Column Layout: Event Details Form (Left) & Steps Checklist Editor (Right) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Left Form: Edit Event Details & Parameters -->
            <div class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
                <h3 class="font-bold text-rksBlue text-lg flex items-center gap-2 border-b border-slate-100 pb-3">
                    <i class="fa-solid fa-sliders text-rksGold"></i>
                    <span>Parametrat e Trigerit</span>
                </h3>

                <form method="POST" action="" class="space-y-4">
                    <input type="hidden" name="action" value="update_event">
                    <input type="hidden" name="event_id" value="<?php echo $selected_event['id']; ?>">

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Titulli i Ngjarjes Jetësore</label>
                        <input type="text" name="title" required value="<?php echo htmlspecialchars($selected_event['title']); ?>" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Përshkrimi / Mesazhi Parashikues</label>
                        <textarea name="description" required rows="4" class="w-full border border-slate-200 rounded-lg p-2 text-xs leading-relaxed"><?php echo htmlspecialchars($selected_event['description']); ?></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4 bg-slate-50 p-3 rounded-lg border border-slate-100">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase">Lloji i Trigerit</label>
                            <span class="text-xs font-bold text-slate-700 block mt-0.5"><?php echo strtoupper($selected_event['trigger_type']); ?></span>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Vlera e Trigerit</label>
                            <input type="number" name="trigger_value" required value="<?php echo $selected_event['trigger_value']; ?>" class="w-full border border-slate-200 rounded p-1 text-xs font-sans">
                            <span class="text-[9px] text-slate-400 font-medium">mosha (vjet) ose ditët para skadimit</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Statusi i Rregullës</label>
                        <select name="status" class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                            <option value="active" <?php echo $selected_event['status'] === 'active' ? 'selected' : ''; ?>>Aktive (Skantoret do ta vlerësojnë)</option>
                            <option value="inactive" <?php echo $selected_event['status'] === 'inactive' ? 'selected' : ''; ?>>Jo-Aktive (Rregulla e pezulluar)</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full bg-rksBlue hover:bg-rksBlueDark text-white font-bold py-2 px-4 rounded-lg transition text-xs shadow">
                        Përditëso Rregullat
                    </button>
                </form>
            </div>

            <!-- Right Checklist Steps Editor -->
            <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-6">
                
                <div class="flex justify-between items-center border-b border-slate-100 pb-3 flex-wrap gap-2">
                    <h3 class="font-bold text-rksBlue text-lg flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-rksGold"></i>
                        <span>Lista e Hapave Administrativë (Udhëzuesi)</span>
                    </h3>
                    <button onclick="$('#addStepForm').slideToggle(300)" class="bg-indigo-50 hover:bg-indigo-100 text-rksBlue border border-indigo-200 font-bold text-[10px] py-1.5 px-3 rounded-lg transition flex items-center gap-1">
                        <i class="fa-solid fa-plus"></i> Shto Hap
                    </button>
                </div>

                <!-- Add Step Form (Collapsible) -->
                <div id="addStepForm" class="bg-slate-50 p-4 border border-slate-200 rounded-xl space-y-3 hidden">
                    <h4 class="font-bold text-slate-700 text-xs">Krijo Hap të Ri për këtë ngjarje</h4>
                    
                    <form method="POST" action="" class="space-y-3">
                        <input type="hidden" name="action" value="add_step">
                        <input type="hidden" name="event_id" value="<?php echo $selected_event_id; ?>">
                        
                        <div class="grid grid-cols-4 gap-2">
                            <div class="col-span-1">
                                <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Radha*</label>
                                <input type="number" name="step_order" required value="<?php echo count($steps) + 1; ?>" class="w-full border border-slate-200 rounded p-1.5 text-xs font-sans">
                            </div>
                            <div class="col-span-3">
                                <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Titulli i Hapit*</label>
                                <input type="text" name="title" required placeholder="p.sh. Pagesa e taksës" class="w-full border border-slate-200 rounded p-1.5 text-xs">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Institucioni Përgjegjës*</label>
                            <input type="text" name="responsible_institution" required placeholder="p.sh. Ministria e Punëve të Brendshme" class="w-full border border-slate-200 rounded p-1.5 text-xs">
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Përshkrimi i Hapit*</label>
                            <textarea name="description" required rows="2" placeholder="Detajet se si qytetari mund ta përfundojë këtë hap..." class="w-full border border-slate-200 rounded p-1.5 text-xs"></textarea>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Lidhja e Jashtme (URL e-Kosova)</label>
                            <input type="url" name="external_link" placeholder="https://ekosova.rks-gov.net/..." class="w-full border border-slate-200 rounded p-1.5 text-xs font-sans">
                        </div>

                        <div class="flex gap-2">
                            <button type="submit" class="bg-rksBlue hover:bg-rksBlueDark text-white font-bold text-xs py-1.5 px-4 rounded transition">
                                Ruaj Hapin
                            </button>
                            <button type="button" onclick="$('#addStepForm').slideUp(300)" class="bg-white border border-slate-200 text-slate-700 font-bold text-xs py-1.5 px-4 rounded transition">
                                Anulo
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Step Checklist Display -->
                <div class="space-y-4">
                    <?php if (empty($steps)): ?>
                        <p class="text-xs text-slate-400 text-center py-6 italic">Nuk ka hapa të krijuar për këtë ngjarje jetësore.</p>
                    <?php else: ?>
                        <?php foreach ($steps as $st): ?>
                            <div class="p-4 bg-slate-50 border border-slate-100 rounded-xl relative hover:border-slate-300 transition group">
                                <!-- Delete button on hover -->
                                <a href="?event_id=<?php echo $selected_event_id; ?>&delete_step_id=<?php echo $st['id']; ?>" onclick="return confirm('A jeni të sigurtë që doni ta fshini këtë hap?')" class="absolute top-3 right-3 text-red-500 hover:text-red-700 opacity-0 group-hover:opacity-100 transition duration-150" title="Fshij hapin">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </a>

                                <div class="space-y-2">
                                    <div class="flex justify-between items-start pr-6 flex-wrap gap-2">
                                        <h4 class="font-extrabold text-sm text-rksBlue">
                                            <?php echo $st['step_order']; ?>. <?php echo htmlspecialchars($st['title']); ?>
                                        </h4>
                                        <span class="bg-indigo-50 text-rksBlue text-[9px] font-bold px-2 py-0.5 rounded font-sans uppercase">
                                            <?php echo htmlspecialchars($st['responsible_institution']); ?>
                                        </span>
                                    </div>
                                    <p class="text-slate-600 text-xs leading-relaxed"><?php echo htmlspecialchars($st['description']); ?></p>
                                    
                                    <?php if (!empty($st['external_link'])): ?>
                                        <div class="pt-1">
                                            <a href="<?php echo htmlspecialchars($st['external_link']); ?>" target="_blank" class="text-[10px] text-rksBlue font-bold hover:underline font-sans inline-flex items-center gap-0.5">
                                                <i class="fa-solid fa-arrow-up-right-from-square text-[8px]"></i> e-Kosova Link
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>

        </div>

    </div>

<?php
include_once '../includes/footer.php';
?>
