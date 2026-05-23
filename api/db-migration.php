<?php
include_once __DIR__ . '/../config/db.php';

try {
    echo "Starting migration...\n";

    // 1. Add columns to users table if they don't exist
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_first_login TINYINT DEFAULT 1 AFTER password");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS parent_id INT NULL AFTER id");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS municipality VARCHAR(100) DEFAULT 'Prishtinë' AFTER phone");
    
    // Add foreign key constraint for parent_id
    try {
        $pdo->exec("ALTER TABLE users ADD CONSTRAINT fk_user_parent FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE SET NULL");
    } catch (PDOException $e) {
        // Might fail if constraint already exists, which is fine
    }

    echo "Columns added to 'users' table successfully.\n";

    // 2. Create user_documents table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `user_documents` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `document_type` VARCHAR(50) NOT NULL, -- 'leternjoftimi', 'pasaporta', 'leja_kerrit', 'regjistrimi_kerrit', 'tatim_prone', 'viza_schengen', 'kartela_bankare', 'kontrata_sherbimit', 'vaksinim_kafshve', 'certifikata_fiskale', 'libreza_sanitare', 'kontrata_qirase', 'sigurimi_kasko'
            `document_name` VARCHAR(100) NOT NULL,
            `document_number` VARCHAR(50) NULL,
            `expiry_date` DATE NOT NULL,
            `status` VARCHAR(20) DEFAULT 'active', -- 'active', 'expired'
            `additional_info` VARCHAR(255) NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");
    echo "Table 'user_documents' created successfully.\n";

    // 3. Clear existing documents to make migration re-runnable
    $pdo->exec("DELETE FROM user_documents");

    // 4. Insert mock documents for our test citizens
    // Current date is 2026-05-22
    $today = date('Y-m-d');
    
    // Find IDs of our citizens
    $stmt = $pdo->query("SELECT id, full_name, personal_number FROM users");
    $users = [];
    while ($r = $stmt->fetch()) {
        $users[$r['personal_number']] = $r['id'];
    }

    // Set first login to 0 for seed accounts except testuser
    $pdo->exec("UPDATE users SET is_first_login = 0 WHERE personal_number IN ('1000000001', '1000000002', '1234567890', '1234567891', '1234567892', '1234567893')");
    // Make testuser have is_first_login = 1 and password = 'testuser@prokosova.rks-gov.net' or personal_number
    $pdo->exec("UPDATE users SET is_first_login = 1, password = '1111111111' WHERE personal_number = '1111111111'");

    // Set parent link: Valbona Rexhepi (id=6) has a child (say we register a new 16-year-old child for testing)
    // Let's create a child citizen (16 years old, parent is Valbona)
    // Personal number 1234567894, Name: Dion Rexhepi, birth date: 2010-05-30, password is personal_number
    try {
        $child_pwd = password_hash('1234567894', PASSWORD_DEFAULT);
        $pdo->exec("
            INSERT INTO users (parent_id, personal_number, email, password, is_first_login, full_name, phone, municipality, birth_date, gender, role)
            VALUES ({$users['1234567893']}, '1234567894', 'dion.rexhepi@gmail.com', '1234567894', 1, 'Dion Rexhepi', '+38345123123', 'Prishtinë', '2010-05-30', 'M', 'citizen')
            ON DUPLICATE KEY UPDATE parent_id = {$users['1234567893']}
        ");
        echo "Child Dion Rexhepi (16 years old) registered and linked to Valbona Rexhepi.\n";
    } catch (PDOException $e) {
        echo "Error inserting child: " . $e->getMessage() . "\n";
    }

    // Refresh users list
    $stmt = $pdo->query("SELECT id, personal_number FROM users");
    while ($r = $stmt->fetch()) {
        $users[$r['personal_number']] = $r['id'];
    }

    // Now seed documents for Valbona Rexhepi (1234567893)
    $valbona_id = $users['1234567893'];
    
    $docsValbona = [
        ['leternjoftimi', 'Letërnjoftimi RKS', 'N12345678', date('Y-m-d', strtotime('+31 days')), 'Active', 'Republika e Kosovës'], // 31 days (Green)
        ['pasaporta', 'Pasaporta Biometrike RKS', 'P87654321', date('Y-m-d', strtotime('+15 days')), 'Active', 'Diplomatike'], // 15 days (Yellow)
        ['leja_kerrit', 'Leja e Vozitjes', 'L99887766', date('Y-m-d', strtotime('+7 days')), 'Active', 'Kategoritë: B, C'], // 7 days (Red)
        ['regjistrimi_kerrit', 'Regjistrimi i Automjetit', '01-234-AB', date('Y-m-d', strtotime('+1 days')), 'Active', 'Golf VII - Auto-Parku'], // 1 day (Red Flash)
        ['tatim_prone', 'Tatimi në Pronë (Komuna)', 'OBJ-90088', date('Y-m-d', strtotime('+24 days')), 'Active', 'Kësti i parë - Prishtinë'], // 24 days (Green)
        ['viza_schengen', 'Viza Schengen', 'V-55443322', date('Y-m-d', strtotime('+90 days')), 'Active', 'Qëndrimi: 90 ditë brenda 180 ditëve'],
        ['kartela_bankare', 'Kartela Bankare (NLB Visa)', '4530-****-****-1122', date('Y-m-d', strtotime('+30 days')), 'Active', 'NLB Prishtinë'], // 30 days (Green)
        ['kontrata_sherbimit', 'Kontrata e Internetit (IPKO)', 'IP-443322', date('Y-m-d', strtotime('+10 days')), 'Active', '100 Mbps Duo Gold'], // 10 days (Yellow)
        ['vaksinim_kafshve', 'Vaksinimi i Qenit (Rabies)', 'PET-8877', date('Y-m-d', strtotime('+360 days')), 'Active', 'Emri i kafshës: Boni'],
        ['vaksinim_femijes', 'Vaksinimi i Fëmijës (DTP/MMR)', 'VAK-BABY-12', date('Y-m-d', strtotime('+15 days')), 'Active', 'Fëmija: Arian Rexhepi']
    ];

    $stmtDoc = $pdo->prepare("
        INSERT INTO user_documents (user_id, document_type, document_name, document_number, expiry_date, status, additional_info)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($docsValbona as $d) {
        $stmtDoc->execute([$valbona_id, $d[0], $d[1], $d[2], $d[3], $d[4], $d[5]]);
    }
    echo "Seeded documents for Valbona Rexhepi.\n";

    // Seed documents for Arbër Krasniqi (1234567891) - Business owner
    $arber_id = $users['1234567891'];
    $docsArber = [
        ['leternjoftimi', 'Letërnjoftimi RKS', 'N22334455', date('Y-m-d', strtotime('+400 days')), 'Active', 'Republika e Kosovës'],
        ['certifikata_fiskale', 'Çertifikata Digjitale për E-Fiskalizim', 'FISK-RKS-99', date('Y-m-d', strtotime('+7 days')), 'Active', 'Operator: Printec Kosova'], // 7 days (Red)
        ['libreza_sanitare', 'Libreza Sanitare e Punëtorëve', 'SAN-8811', date('Y-m-d', strtotime('+15 days')), 'Active', 'Gastronomia - Inspekcioni Sanitar'], // 15 days (Yellow)
        ['kontrata_qirase', 'Kontrata e Qirasë së Lokalit', 'QIRA-009', date('Y-m-d', strtotime('+30 days')), 'Active', 'Lokali Prishtinë Qendër'] // 30 days (Green)
    ];

    foreach ($docsArber as $d) {
        $stmtDoc->execute([$arber_id, $d[0], $d[1], $d[2], $d[3], $d[4], $d[5]]);
    }
    echo "Seeded documents for Arbër Krasniqi.\n";

    echo "Migration completed successfully!\n";

} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
