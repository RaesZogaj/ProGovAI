<?php
include_once '../config/db.php';
include_once '../includes/header.php';

// Access Control - Strictly Admin only for Role Management
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$success_msg = "";
$error_msg = "";

// 1. Handle Create / Edit User Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Add User Action
    if ($_POST['action'] === 'add_user') {
        $personal_number = trim($_POST['personal_number']);
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $municipality = !empty($_POST['municipality']) ? trim($_POST['municipality']) : 'Prishtinë';
        $birth_date = $_POST['birth_date'];
        $gender = $_POST['gender'];
        $role = $_POST['role'];
        
        // Optional parameters
        $id_expiry_date = !empty($_POST['id_expiry_date']) ? $_POST['id_expiry_date'] : null;
        $business_name = !empty($_POST['business_name']) ? $_POST['business_name'] : null;
        $business_registration_date = !empty($_POST['business_registration_date']) ? $_POST['business_registration_date'] : null;
        
        // Default password is set to personal_number (for first login)
        $password = password_hash($personal_number, PASSWORD_DEFAULT);

        if (strlen($personal_number) !== 10 || !is_numeric($personal_number)) {
            $error_msg = "Numri Personal duhet të jetë saktësisht 10 shifra.";
        } elseif (empty($full_name) || empty($email) || empty($phone) || empty($birth_date)) {
            $error_msg = "Të gjitha fushat e obligueshme duhet të plotësohen.";
        } elseif (!in_array($role, ['admin', 'officer', 'citizen'])) {
            $error_msg = "Roli i përzgjedhur nuk është valid.";
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users (personal_number, email, password, is_first_login, full_name, phone, municipality, birth_date, gender, role, id_expiry_date, business_name, business_registration_date)
                    VALUES (?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $personal_number, $email, $password, $full_name, $phone, $municipality, $birth_date, $gender, $role,
                    $id_expiry_date, $business_name, $business_registration_date
                ]);
                $success_msg = "Përdoruesi {$full_name} me rolin [" . getRoleLabel($role) . "] u shtua me sukses. Fjalëkalimi i parë është: " . htmlspecialchars($personal_number);
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $error_msg = "Gabim: Numri Personal ose Email-i tashmë ekziston.";
                } else {
                    $error_msg = "Gabim gjatë shtimit: " . $e->getMessage();
                }
            }
        }
    }
    
    // Edit User Action
    if ($_POST['action'] === 'edit_user') {
        $user_id = intval($_POST['user_id']);
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $municipality = !empty($_POST['municipality']) ? trim($_POST['municipality']) : 'Prishtinë';
        $birth_date = $_POST['birth_date'];
        $gender = $_POST['gender'];
        $role = $_POST['role'];
        
        // Optional
        $id_expiry_date = !empty($_POST['id_expiry_date']) ? $_POST['id_expiry_date'] : null;
        $business_name = !empty($_POST['business_name']) ? $_POST['business_name'] : null;
        $business_registration_date = !empty($_POST['business_registration_date']) ? $_POST['business_registration_date'] : null;

        if (empty($full_name) || empty($email) || empty($phone) || empty($birth_date)) {
            $error_msg = "Të gjitha fushat kryesore duhet të plotësohen.";
        } elseif (!in_array($role, ['admin', 'officer', 'citizen'])) {
            $error_msg = "Roli nuk është valid.";
        } else {
            try {
                // Check that we aren't changing our own role or lock our account
                if ($user_id === intval($_SESSION['user_id']) && $role !== 'admin') {
                    $error_msg = "Nuk mund të ndryshoni rolin tuaj vetjak të Administratorit për të shmangur bllokimin e sistemit.";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET full_name = ?, email = ?, phone = ?, municipality = ?, birth_date = ?, gender = ?, role = ?, 
                            id_expiry_date = ?, business_name = ?, business_registration_date = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $full_name, $email, $phone, $municipality, $birth_date, $gender, $role,
                        $id_expiry_date, $business_name, $business_registration_date, $user_id
                    ]);
                    $success_msg = "Të dhënat e përdoruesit u përditësuan me sukses.";
                }
            } catch (PDOException $e) {
                $error_msg = "Gabim gjatë përditësimit: " . $e->getMessage();
            }
        }
    }
}

// 2. Handle Deleting User
if (isset($_GET['delete_user_id'])) {
    $delete_id = intval($_GET['delete_user_id']);
    
    if ($delete_id === intval($_SESSION['user_id'])) {
        $error_msg = "Gabim: Nuk mund të fshini llogarinë tuaj active me të cilën jeni kyçur.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$delete_id]);
            $success_msg = "Përdoruesi u fshi me sukses nga sistemi.";
        } catch (PDOException $e) {
            $error_msg = "Gabim gjatë fshirjes: " . $e->getMessage();
        }
    }
}

// 3. Search and List Users
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if (!empty($search)) {
    $stmtUsers = $pdo->prepare("
        SELECT * FROM users 
        WHERE (full_name LIKE ? OR personal_number LIKE ? OR email LIKE ? OR role LIKE ?)
        ORDER BY role ASC, created_at DESC
    ");
    $stmtUsers->execute(["%$search%", "%$search%", "%$search%", "%$search%"]);
} else {
    $stmtUsers = $pdo->query("SELECT * FROM users ORDER BY role ASC, created_at DESC");
}
$users = $stmtUsers->fetchAll();
?>

    <!-- Sidebar Navigation -->
    <?php include_once '../includes/admin-sidebar.php'; ?>

    <!-- Main Content Grid -->
    <div class="flex-grow p-6 md:p-8 space-y-6">

        <!-- Top Header -->
        <div class="flex justify-between items-center flex-wrap gap-4 border-b border-slate-200 pb-4">
            <div>
                <h2 class="text-2xl md:text-3xl font-extrabold text-rksBlue">Menaxhimi i Roleve & Përdoruesve</h2>
                <p class="text-xs text-slate-500 mt-1">Shtoni administratorë të rinj, zyrtarë shtetërorë apo ndryshoni rolet dhe të dhënat e qytetarëve.</p>
            </div>
            <button id="toggleUserFormBtn" class="bg-rksBlue hover:bg-rksBlueDark text-white font-bold text-xs py-2 px-4 rounded-lg shadow transition flex items-center gap-1">
                <i class="fa-solid fa-user-shield"></i> Regjistro Përdorues të Ri
            </button>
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

        <!-- Create User Card (Collapsible) -->
        <div id="addUserCard" class="bg-white rounded-2xl shadow-md border border-slate-100 p-6 space-y-4 hidden">
            <h3 class="font-bold text-rksBlue text-lg flex items-center gap-2 border-b border-slate-100 pb-3">
                <i class="fa-solid fa-user-plus text-rksGold"></i>
                <span>Regjistro Përdorues të Ri me Rol Specifik</span>
            </h3>

            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="add_user">
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Numri Personal (10 shifra)*</label>
                        <input type="text" name="personal_number" required maxlength="10" placeholder="10 shifra" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Emri dhe Mbiemri i Plotë*</label>
                        <input type="text" name="full_name" required placeholder="p.sh. Valon Berisha" class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Përzgjedh Rolin Shtetëror*</label>
                        <select name="role" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-bold text-rksBlue">
                            <option value="citizen">Qytetar (Citizen)</option>
                            <option value="officer">Zyrtar Shtetëror (Officer)</option>
                            <option value="admin">Administrator Sistemi (Admin)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Gjinia*</label>
                        <select name="gender" required class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                            <option value="M">Mashkull</option>
                            <option value="F">Femër</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Email Adresa*</label>
                        <input type="email" name="email" required placeholder="emri@example.com" class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Numri i Telefonit*</label>
                        <input type="text" name="phone" required placeholder="+38344111222" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Data e Lindjes*</label>
                        <input type="date" name="birth_date" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Skadimi i Letërnjoftimit</label>
                        <input type="date" name="id_expiry_date" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Komuna (Për Alarme)*</label>
                        <select name="municipality" required class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                            <option value="Prishtinë">Prishtinë</option>
                            <option value="Prizren">Prizren</option>
                            <option value="Pejë">Pejë</option>
                            <option value="Mitrovicë">Mitrovicë</option>
                            <option value="Gjakovë">Gjakovë</option>
                            <option value="Gjilan">Gjilan</option>
                            <option value="Ferizaj">Ferizaj</option>
                        </select>
                    </div>
                </div>

                <div class="bg-slate-50 p-3 rounded-lg border border-slate-100 space-y-1">
                    <p class="text-[10px] font-bold text-slate-500 uppercase">Shënim mbi Biznesin (Vetëm nëse keni llogari biznesi):</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] text-slate-600">Emri i Biznesit</label>
                            <input type="text" name="business_name" placeholder="p.sh. Smart Solutions Sh.P.K." class="w-full border border-slate-200 rounded p-1 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-600">Data e Regjistrimit të Biznesit</label>
                            <input type="date" name="business_registration_date" class="w-full border border-slate-200 rounded p-1 text-xs font-sans">
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="submit" class="bg-rksBlue hover:bg-rksBlueDark text-white font-bold text-xs py-2 px-5 rounded-lg shadow transition">
                        Regjistro Përdoruesin
                    </button>
                    <button type="button" onclick="$('#addUserCard').slideUp(300)" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs py-2 px-5 rounded-lg transition">
                        Anulo
                    </button>
                </div>
            </form>
        </div>

        <!-- Edit User Card (Hidden by default, triggered dynamically by JS) -->
        <div id="editUserCard" class="bg-amber-50/50 rounded-2xl shadow-md border border-amber-200 p-6 space-y-4 hidden">
            <h3 class="font-bold text-rksBlue text-lg flex items-center gap-2 border-b border-amber-200 pb-3">
                <i class="fa-solid fa-user-pen text-rksGold"></i>
                <span>Ndrysho Të Dhënat dhe Rolin e Përdoruesit</span>
            </h3>

            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" id="edit_user_id" name="user_id" value="">
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Numri Personal (Jo i ndryshueshëm)</label>
                        <input type="text" id="edit_personal_number" disabled class="w-full border border-slate-200 bg-slate-100 rounded-lg p-2 text-xs font-bold font-sans">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Emri dhe Mbiemri i Plotë*</label>
                        <input type="text" id="edit_full_name" name="full_name" required class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Roli në Sistem*</label>
                        <select id="edit_role" name="role" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-bold text-rksBlue">
                            <option value="citizen">Qytetar (Citizen)</option>
                            <option value="officer">Zyrtar Shtetëror (Officer)</option>
                            <option value="admin">Administrator Sistemi (Admin)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Gjinia*</label>
                        <select id="edit_gender" name="gender" required class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                            <option value="M">Mashkull</option>
                            <option value="F">Femër</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Email Adresa*</label>
                        <input type="email" id="edit_email" name="email" required class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Numri i Telefonit*</label>
                        <input type="text" id="edit_phone" name="phone" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Data e Lindjes*</label>
                        <input type="date" id="edit_birth_date" name="birth_date" required class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Skadimi i Letërnjoftimit</label>
                        <input type="date" id="edit_id_expiry" name="id_expiry_date" class="w-full border border-slate-200 rounded-lg p-2 text-xs font-sans">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Komuna (Për Alarme)*</label>
                        <select id="edit_municipality" name="municipality" required class="w-full border border-slate-200 rounded-lg p-2 text-xs">
                            <option value="Prishtinë">Prishtinë</option>
                            <option value="Prizren">Prizren</option>
                            <option value="Pejë">Pejë</option>
                            <option value="Mitrovicë">Mitrovicë</option>
                            <option value="Gjakovë">Gjakovë</option>
                            <option value="Gjilan">Gjilan</option>
                            <option value="Ferizaj">Ferizaj</option>
                        </select>
                    </div>
                </div>

                <div class="bg-slate-50 p-3 rounded-lg border border-slate-100 space-y-1">
                    <p class="text-[10px] font-bold text-slate-500 uppercase">Shënim mbi Biznesin:</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] text-slate-600">Emri i Biznesit</label>
                            <input type="text" id="edit_business_name" name="business_name" class="w-full border border-slate-200 rounded p-1 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-600">Data e Regjistrimit të Biznesit</label>
                            <input type="date" id="edit_business_date" name="business_registration_date" class="w-full border border-slate-200 rounded p-1 text-xs font-sans">
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs py-2 px-5 rounded-lg shadow transition">
                        Ruaj Ndryshimet
                    </button>
                    <button type="button" onclick="$('#editUserCard').slideUp(300)" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs py-2 px-5 rounded-lg transition">
                        Anulo
                    </button>
                </div>
            </form>
        </div>

        <!-- Users Table Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
            
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                <h3 class="font-bold text-rksBlue text-lg">Regjistri i Përdoruesve Shtetërorë</h3>
                
                <!-- Search bar -->
                <form method="GET" action="" class="w-full sm:w-72 relative">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Kërko me Emër, ID, Email, ose Rol..." class="w-full border border-slate-200 rounded-lg pl-3 pr-9 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-rksBlue">
                    <button type="submit" class="absolute right-2 top-2 text-slate-400 hover:text-rksBlue">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-bold uppercase border-b border-slate-100">
                            <th class="py-3 px-4">Emri dhe Kontaktet</th>
                            <th class="py-3 px-4">Numri Personal</th>
                            <th class="py-3 px-4">Data e Lindjes</th>
                            <th class="py-3 px-4 text-center">Roli</th>
                            <th class="py-3 px-4 text-center">Veprimet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400 italic">Nuk u gjet asnjë përdorues.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): 
                                $roleBadge = 'bg-slate-100 text-slate-700 border border-slate-200';
                                if ($u['role'] === 'admin') {
                                    $roleBadge = 'bg-red-50 text-red-700 border border-red-200 font-bold';
                                } elseif ($u['role'] === 'officer') {
                                    $roleBadge = 'bg-amber-50 text-amber-700 border border-amber-200 font-bold';
                                } elseif ($u['role'] === 'citizen') {
                                    $roleBadge = 'bg-blue-50 text-blue-700 border border-blue-200';
                                }
                            ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-4">
                                        <p class="font-bold text-slate-800"><?php echo htmlspecialchars($u['full_name']); ?></p>
                                        <p class="text-slate-400 text-[10px] font-sans"><?php echo htmlspecialchars($u['email']); ?> | <?php echo htmlspecialchars($u['phone']); ?></p>
                                    </td>
                                    <td class="py-3 px-4 font-sans font-semibold text-slate-600"><?php echo htmlspecialchars($u['personal_number']); ?></td>
                                    <td class="py-3 px-4 font-sans"><?php echo formatDateAl($u['birth_date']); ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] <?php echo $roleBadge; ?>">
                                            <?php echo strtoupper($u['role']); ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center space-x-1">
                                        <!-- Edit button triggers JS helper -->
                                        <button onclick="triggerEdit(<?php echo htmlspecialchars(json_encode($u)); ?>)" class="bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 font-bold py-1 px-2.5 rounded text-[10px] transition inline-flex items-center gap-1">
                                            <i class="fa-solid fa-user-pen text-[9px]"></i> Ndrysho
                                        </button>
                                        <!-- Delete button with check -->
                                        <a href="?delete_user_id=<?php echo $u['id']; ?>" onclick="return confirm('A jeni të sigurtë që doni ta fshini këtë përdorues? Të gjitha dhënat dhe njoftimet e tij do të fshihen.')" class="bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold py-1 px-2.5 rounded text-[10px] transition inline-flex items-center gap-1">
                                            <i class="fa-solid fa-trash text-[9px]"></i> Fshij
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

<!-- Collapsible Add user trigger and Edit Trigger scripts -->
<script>
$(document).ready(function() {
    $('#toggleUserFormBtn').on('click', function() {
        $('#editUserCard').slideUp(200);
        $('#addUserCard').slideToggle(300);
    });
});

/**
 * Pre-fills and opens the edit user block
 */
function triggerEdit(user) {
    $('#addUserCard').slideUp(200);
    
    // Set fields
    $('#edit_user_id').val(user.id);
    $('#edit_personal_number').val(user.personal_number);
    $('#edit_full_name').val(user.full_name);
    $('#edit_role').val(user.role);
    $('#edit_gender').val(user.gender);
    $('#edit_email').val(user.email);
    $('#edit_phone').val(user.phone);
    $('#edit_birth_date').val(user.birth_date);
    $('#edit_id_expiry').val(user.id_expiry_date);
    $('#edit_municipality').val(user.municipality || 'Prishtinë');
    $('#edit_business_name').val(user.business_name);
    $('#edit_business_date').val(user.business_registration_date);
    
    // Open panel
    $('#editUserCard').slideDown(300);
    
    // Smooth scroll to top of form
    $('html, body').animate({
        scrollTop: $("#editUserCard").offset().top - 80
    }, 400);
}
</script>

<?php
include_once '../includes/footer.php';
?>
