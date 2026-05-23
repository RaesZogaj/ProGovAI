-- Create Database
CREATE DATABASE IF NOT EXISTS `prokosova_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `prokosova_db`;

-- Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `personal_number` VARCHAR(10) UNIQUE NOT NULL, -- Kosovo personal ID (10 digits)
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `birth_date` DATE NOT NULL,
    `gender` ENUM('M','F') NOT NULL,
    `role` ENUM('admin', 'officer', 'citizen') NOT NULL DEFAULT 'citizen',
    `id_expiry_date` DATE NULL,
    `business_registration_date` DATE NULL,
    `business_name` VARCHAR(150) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Life Events Table
CREATE TABLE IF NOT EXISTS `life_events` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(100) NOT NULL,              -- Event title (e.g. "Mbushja e 18 viteve")
    `description` TEXT NOT NULL,                -- Event description
    `category` ENUM('citizen', 'business') NOT NULL DEFAULT 'citizen',
    `trigger_type` ENUM('age', 'expiry', 'date_match') NOT NULL,
    `trigger_value` INT NOT NULL,               -- age in years, or days before expiry
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Action Steps Table (Checklist steps for each event)
CREATE TABLE IF NOT EXISTS `action_steps` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `event_id` INT NOT NULL,
    `step_order` INT NOT NULL DEFAULT 1,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `responsible_institution` VARCHAR(100) NOT NULL, -- e.g. "Ministria e Punëve të Brendshme"
    `external_link` VARCHAR(255) NULL,
    FOREIGN KEY (`event_id`) REFERENCES `life_events`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Citizen Events Table (Instantiated events for users)
CREATE TABLE IF NOT EXISTS `citizen_events` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `event_id` INT NOT NULL,
    `status` ENUM('pending', 'in_progress', 'completed') NOT NULL DEFAULT 'pending',
    `scheduled_date` DATE NOT NULL,             -- Date when this event is expected
    `triggered_at` TIMESTAMP NULL DEFAULT NULL, -- When it was actually auto-triggered
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`event_id`) REFERENCES `life_events`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Citizen Steps Table (Status of checklist items for a citizen's active event)
CREATE TABLE IF NOT EXISTS `citizen_steps` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `citizen_event_id` INT NOT NULL,
    `step_id` INT NOT NULL,
    `status` ENUM('pending', 'completed') NOT NULL DEFAULT 'pending',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`citizen_event_id`) REFERENCES `citizen_events`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`step_id`) REFERENCES `action_steps`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Notifications Table
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `citizen_event_id` INT NULL,
    `title` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `channel` ENUM('email', 'sms', 'system') NOT NULL DEFAULT 'system',
    `status` ENUM('sent', 'read', 'archived') NOT NULL DEFAULT 'sent',
    `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`citizen_event_id`) REFERENCES `citizen_events`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- SEED DATA
-- --------------------------------------------------------

-- Insert Users (Password is md5('password123') for easy checks: '482c811da5d5b4bc6d497ffa98491e38')
-- We will support raw md5 password check for simplicity in this local prototype, or standard password_hash. Let's use password_hash(password, PASSWORD_DEFAULT).
-- Let's pre-generate password_hash for 'password123': '$2y$10$v2P20L67sJ88s8y/F151O.qZ/fWn3Yf8aQ5NoxUf3s.z6uB4w0fK2'
-- Let's insert Admin, Officer, and Citizens:
-- 1. Admin
-- 2. Zyrtar (Officer)
-- 3. Citizen: Liridon Gashi - turning 18 soon (Born June 5, 2008 -> 18 on June 5, 2026. Current date is May 22, 2026)
-- 4. Citizen: Arbër Krasniqi - registered a business on May 20, 2026.
-- 5. Citizen: Bajram Morina - turning 65 on June 15, 2026 (Born June 15, 1961)
-- 6. Citizen: Valbona Rexhepi - ID Card expires on June 20, 2026 (30 days from now)

INSERT INTO `users` (`id`, `personal_number`, `email`, `password`, `full_name`, `phone`, `birth_date`, `gender`, `role`, `id_expiry_date`, `business_registration_date`, `business_name`) VALUES
(1, '1000000001', 'admin@prokosova.rks-gov.net', '$2y$10$v2P20L67sJ88s8y/F151O.qZ/fWn3Yf8aQ5NoxUf3s.z6uB4w0fK2', 'Admin ProKosova', '+38344111222', '1985-01-01', 'M', 'admin', '2030-01-01', NULL, NULL),
(2, '1000000002', 'zyrtar@prokosova.rks-gov.net', '$2y$10$v2P20L67sJ88s8y/F151O.qZ/fWn3Yf8aQ5NoxUf3s.z6uB4w0fK2', 'Valon Kastrati', '+38344333444', '1990-05-15', 'M', 'officer', '2028-05-15', NULL, NULL),
(3, '1234567890', 'liridon.gashi@gmail.com', '$2y$10$v2P20L67sJ88s8y/F151O.qZ/fWn3Yf8aQ5NoxUf3s.z6uB4w0fK2', 'Liridon Gashi', '+38345555666', '2008-06-05', 'M', 'citizen', '2028-06-05', NULL, NULL),
(4, '1234567891', 'arber.krasniqi@outlook.com', '$2y$10$v2P20L67sJ88s8y/F151O.qZ/fWn3Yf8aQ5NoxUf3s.z6uB4w0fK2', 'Arbër Krasniqi', '+38349112233', '1992-10-12', 'M', 'citizen', '2032-10-12', '2026-05-20', 'Krasniqi Tech Sh.P.K.'),
(5, '1234567892', 'bajram.morina@gmail.com', '$2y$10$v2P20L67sJ88s8y/F151O.qZ/fWn3Yf8aQ5NoxUf3s.z6uB4w0fK2', 'Bajram Morina', '+38344778899', '1961-06-15', 'M', 'citizen', '2026-06-15', NULL, NULL),
(6, '1234567893', 'valbona.rexhepi@gmail.com', '$2y$10$v2P20L67sJ88s8y/F151O.qZ/fWn3Yf8aQ5NoxUf3s.z6uB4w0fK2', 'Valbona Rexhepi', '+38345667788', '1988-11-20', 'F', 'citizen', '2026-06-22', NULL, NULL);

-- Insert Life Events
-- ID 1: turning 18
-- ID 2: ID card expiring
-- ID 3: Starting a business
-- ID 4: Retirement
INSERT INTO `life_events` (`id`, `title`, `description`, `category`, `trigger_type`, `trigger_value`, `status`) VALUES
(1, 'Gati për të mbushur 18 vjet (Të drejtat & Detyrimet)', 'Sistemi ka detektuar që së shpejti mbushni 18 vjet. Kjo do të thotë që fitoni të drejtën e votës dhe duhet të pajiseni me Letërnjoftim të Republikës së Kosovës.', 'citizen', 'age', 18, 'active'),
(2, 'Skadimi i Letërnjoftimit', 'Letërnjoftimi juaj skadon pas më pak se 30 ditësh. Ju lutemi të filloni procedurat e përtëritjes për të shmangur gjobat dhe pamundësinë e shërbimeve.', 'citizen', 'expiry', 30, 'active'),
(3, 'Hapja e Biznesit të Ri (Regjistrimi në ARBK)', 'Sistemi ka marrë të dhënat që keni regjistruar një biznes të ri. Ju duhet të kryeni disa obligime fillestare tatimore dhe administrative.', 'business', 'date_match', 0, 'active'),
(4, 'Përgatitja për Pensionim (Mosha 65 vjet)', 'Ju po i afroheni moshës së pensionimit. Ky udhëzues ju ndihmon të aplikoni për pensionin bazë të moshës në Kosovë.', 'citizen', 'age', 65, 'active');

-- Insert Action Steps
-- Steps for Event 1: Turning 18
INSERT INTO `action_steps` (`event_id`, `step_order`, `title`, `description`, `responsible_institution`, `external_link`) VALUES
(1, 1, 'Përgatitja e dokumenteve për Letërnjoftim', 'Ju duhen: Certifikata e lindjes, dëshmia e pagesës së taksës (10 EUR) dhe prezenca e njërit prind nëse nuk keni dokument të mëparshëm.', 'Agjencia e Regjistrimit Civil (ARC)', 'https://arc.rks-gov.net/'),
(1, 2, 'Caktimi i Terminit në Qendrën për Pajisje me Dokumente', 'Caktoni terminin online ose paraqituni fizikisht në komunën tuaj për të bërë fotografimin dhe dhënien e shenjave të gishtave.', 'Agjencia e Regjistrimit Civil (ARC)', 'https://ekosova.rks-gov.net/'),
(1, 3, 'Regjistrimi në Listën Votuese', 'Si shtetas i ri, verifikoni qendrën tuaj të votimit përmes platformës së KQZ-së.', 'Komisioni Qendror i Zgjedhjeve (KQZ)', 'https://kqz-kosova.org/'),
(1, 4, 'Hapja e llogarisë bankare personale', 'Pas marrjes së letërnjoftimit, hapni llogarinë tuaj të parë bankare për të pranuar bursa ose të ardhura të tjera.', 'Banka Qendrore e Kosovës / Bankat Komerciale', NULL);

-- Steps for Event 2: ID Card Expiry
INSERT INTO `action_steps` (`event_id`, `step_order`, `title`, `description`, `responsible_institution`, `external_link`) VALUES
(2, 1, 'Pagesa e taksës për përtëritje', 'Kryeni pagesën e taksës prej 10 EUR përmes e-Kosova ose drejtpërdrejt në bankë/postë.', 'Agjencia e Regjistrimit Civil (ARC)', 'https://ekosova.rks-gov.net/'),
(2, 2, 'Dorëzimi i Letërnjoftimit të vjetër', 'Paraqituni në Qendrën e Pajisjes me Dokumente me letërnjoftimin aktual për të filluar aplikimin e ri.', 'Agjencia e Regjistrimit Civil (ARC)', NULL),
(2, 3, 'Tërheqja e Letërnjoftimit të ri', 'Pas 7-10 ditëve pune, paraqituni për të tërhequr dokumentin e ri fizikisht.', 'Agjencia e Regjistrimit Civil (ARC)', NULL);

-- Steps for Event 3: Starting a business
INSERT INTO `action_steps` (`event_id`, `step_order`, `title`, `description`, `responsible_institution`, `external_link`) VALUES
(3, 1, 'Marrja e Numrit Fiskal dhe Certifikatës së TVSH-së', 'Brenda 15 ditëve nga regjistrimi në ARBK, duhet të pajiseni me numër fiskal unik në Administratën Tatimore.', 'Administrata Tatimore e Kosovës (ATK)', 'https://www.atk-ks.org/'),
(3, 2, 'Deklarimi i llogarisë bankare të biznesit', 'Hapni një llogari bankare të biznesit në njërën nga bankat e licencuara në Kosovë dhe regjistrojeni atë në ATK.', 'Administrata Tatimore e Kosovës (ATK)', NULL),
(3, 3, 'Regjistrimi i punëtorëve të parë', 'Regjistroni stafin tuaj fillestar në sistemin e ATK-së dhe Trustit Pensional para fillimit të punës.', 'Administrata Tatimore / Trusti Pensional', 'https://www.trusti.org/'),
(3, 4, 'Fiskalizimi i Biznesit', 'Nëse punoni me para të gatshme me konsumatorë fundorë, instaloni arkën fiskale të licencuar.', 'Administrata Tatimore e Kosovës (ATK)', NULL);

-- Steps for Event 4: Retirement
INSERT INTO `action_steps` (`event_id`, `step_order`, `title`, `description`, `responsible_institution`, `external_link`) VALUES
(4, 1, 'Mbledhja e dokumentacionit për Pension bazë', 'Përgatitni: Letërnjoftimin e Kosovës (origjinal dhe kopje), llogarinë bankare aktive, dhe dëshmi mbi moshën.', 'Ministria e Financave, Punës dhe Transfereve', 'https://mf.rks-gov.net/'),
(4, 2, 'Dorëzimi i kërkesës për pension', 'Kërkesa dorëzohet në zyrat e Departamentit të Pensioneve në komunën tuaj ose përmes e-Kosova.', 'Departamenti i Pensioneve', 'https://ekosova.rks-gov.net/'),
(4, 3, 'Tërheqja e kursimeve nga Trusti (Nëse ka)', 'Nëse keni kontribuar gjatë jetës suaj të punës, aplikoni pranë Trustit Pensional për tërheqjen e 100% të kursimeve tuaja.', 'Trusti i Kursimeve Pensionale të Kosovës', 'https://www.trusti.org/');

-- Let's pre-generate some notifications and events for users to make the dashboard instantly visual
-- E.g. Valbona Rexhepi has ID expiry active
INSERT INTO `citizen_events` (`id`, `user_id`, `event_id`, `status`, `scheduled_date`, `triggered_at`) VALUES
(1, 6, 2, 'in_progress', '2026-06-22', '2026-05-22 00:00:00');

-- Let's populate the citizen_steps for Valbona (Event 2 has steps 5, 6, 7 in action_steps)
-- We need to check IDs of action_steps or just let it insert dynamically
-- The steps for event 2 will have IDs 5, 6, 7 because of sequential auto_increment
INSERT INTO `citizen_steps` (`citizen_event_id`, `step_id`, `status`) VALUES
(1, 5, 'completed'),
(1, 6, 'pending'),
(1, 7, 'pending');

-- Send Notification to Valbona
INSERT INTO `notifications` (`user_id`, `citizen_event_id`, `title`, `message`, `channel`, `status`) VALUES
(6, 1, 'Kujdes: Letërnjoftimi juaj skadon së shpejti!', 'E nderuar Valbona Rexhepi, letërnjoftimi juaj skadon më 22 Qershor 2026. Sipas rregullave proaktive të Kosovës, ju kemi përgatitur udhëzuesin hap pas hapi për ta përtërirë pa pritur në radhë.', 'email', 'sent'),
(6, 1, 'Letërnjoftimi juaj skadon pas 30 ditësh', 'Sistemi e-Kosova: Letërnjoftimi juaj skadon më 22.06.2026. Aplikoni online ose vizitoni ARC për përtëritje.', 'sms', 'sent');
