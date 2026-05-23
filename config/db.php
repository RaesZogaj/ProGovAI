<?php
// Prevent direct access to config file
if (count(get_included_files()) === ((string)__FILE__ === $_SERVER['SCRIPT_FILENAME'] ? 1 : 0)) {
    header('HTTP/1.0 403 Forbidden');
    exit;
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'prokosova_db');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Lidhja me bazën e të dhënave dështoi: " . $e->getMessage());
}

/**
 * Helper to get user role name in Albanian
 */
function getRoleLabel($role) {
    switch ($role) {
        case 'admin':
            return 'Administrator';
        case 'officer':
            return 'Zyrtar Shtetëror';
        case 'citizen':
            return 'Qytetar';
        default:
            return 'I panjohur';
    }
}

/**
 * Format Date to Albanian style
 */
function formatDateAl($dateStr) {
    if (!$dateStr) return '-';
    $date = new DateTime($dateStr);
    return $date->format('d.m.Y');
}
?>
