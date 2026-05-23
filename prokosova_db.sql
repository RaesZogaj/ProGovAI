-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 23, 2026 at 01:45 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `prokosova_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `action_steps`
--

CREATE TABLE `action_steps` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `step_order` int(11) NOT NULL DEFAULT 1,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `responsible_institution` varchar(100) NOT NULL,
  `external_link` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `action_steps`
--

INSERT INTO `action_steps` (`id`, `event_id`, `step_order`, `title`, `description`, `responsible_institution`, `external_link`) VALUES
(1, 1, 1, 'Përgatitja e dokumenteve për Letërnjoftim', 'Ju duhen: Certifikata e lindjes, dëshmia e pagesës së taksës (10 EUR) dhe prezenca e njërit prind nëse nuk keni dokument të mëparshëm.', 'Agjencia e Regjistrimit Civil (ARC)', 'https://arc.rks-gov.net/'),
(2, 1, 2, 'Caktimi i Terminit në Qendrën për Pajisje me Dokumente', 'Caktoni terminin online ose paraqituni fizikisht në komunën tuaj për të bërë fotografimin dhe dhënien e shenjave të gishtave.', 'Agjencia e Regjistrimit Civil (ARC)', 'https://ekosova.rks-gov.net/'),
(3, 1, 3, 'Regjistrimi në Listën Votuese', 'Si shtetas i ri, verifikoni qendrën tuaj të votimit përmes platformës së KQZ-së.', 'Komisioni Qendror i Zgjedhjeve (KQZ)', 'https://kqz-kosova.org/'),
(4, 1, 4, 'Hapja e llogarisë bankare personale', 'Pas marrjes së letërnjoftimit, hapni llogarinë tuaj të parë bankare për të pranuar bursa ose të ardhura të tjera.', 'Banka Qendrore e Kosovës / Bankat Komerciale', NULL),
(5, 2, 1, 'Pagesa e taksës për përtëritje', 'Kryeni pagesën e taksës prej 10 EUR përmes e-Kosova ose drejtpërdrejt në bankë/postë.', 'Agjencia e Regjistrimit Civil (ARC)', 'https://ekosova.rks-gov.net/'),
(6, 2, 2, 'Dorëzimi i Letërnjoftimit të vjetër', 'Paraqituni në Qendrën e Pajisjes me Dokumente me letërnjoftimin aktual për të filluar aplikimin e ri.', 'Agjencia e Regjistrimit Civil (ARC)', NULL),
(7, 2, 3, 'Tërheqja e Letërnjoftimit të ri', 'Pas 7-10 ditëve pune, paraqituni për të tërhequr dokumentin e ri fizikisht.', 'Agjencia e Regjistrimit Civil (ARC)', NULL),
(8, 3, 1, 'Marrja e Numrit Fiskal dhe Certifikatës së TVSH-së', 'Brenda 15 ditëve nga regjistrimi në ARBK, duhet të pajiseni me numër fiskal unik në Administratën Tatimore.', 'Administrata Tatimore e Kosovës (ATK)', 'https://www.atk-ks.org/'),
(9, 3, 2, 'Deklarimi i llogarisë bankare të biznesit', 'Hapni një llogari bankare të biznesit në njërën nga bankat e licencuara në Kosovë dhe regjistrojeni atë në ATK.', 'Administrata Tatimore e Kosovës (ATK)', NULL),
(10, 3, 3, 'Regjistrimi i punëtorëve të parë', 'Regjistroni stafin tuaj fillestar në sistemin e ATK-së dhe Trustit Pensional para fillimit të punës.', 'Administrata Tatimore / Trusti Pensional', 'https://www.trusti.org/'),
(11, 3, 4, 'Fiskalizimi i Biznesit', 'Nëse punoni me para të gatshme me konsumatorë fundorë, instaloni arkën fiskale të licencuar.', 'Administrata Tatimore e Kosovës (ATK)', NULL),
(12, 4, 1, 'Mbledhja e dokumentacionit për Pension bazë', 'Përgatitni: Letërnjoftimin e Kosovës (origjinal dhe kopje), llogarinë bankare aktive, dhe dëshmi mbi moshën.', 'Ministria e Financave, Punës dhe Transfereve', 'https://mf.rks-gov.net/'),
(13, 4, 2, 'Dorëzimi i kërkesës për pension', 'Kërkesa dorëzohet në zyrat e Departamentit të Pensioneve në komunën tuaj ose përmes e-Kosova.', 'Departamenti i Pensioneve', 'https://ekosova.rks-gov.net/'),
(14, 4, 3, 'Tërheqja e kursimeve nga Trusti (Nëse ka)', 'Nëse keni kontribuar gjatë jetës suaj të punës, aplikoni pranë Trustit Pensional për tërheqjen e 100% të kursimeve tuaja.', 'Trusti i Kursimeve Pensionale të Kosovës', 'https://www.trusti.org/');

-- --------------------------------------------------------

--
-- Table structure for table `citizen_events`
--

CREATE TABLE `citizen_events` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `status` enum('pending','in_progress','completed') NOT NULL DEFAULT 'pending',
  `scheduled_date` date NOT NULL,
  `triggered_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `citizen_steps`
--

CREATE TABLE `citizen_steps` (
  `id` int(11) NOT NULL,
  `citizen_event_id` int(11) NOT NULL,
  `step_id` int(11) NOT NULL,
  `status` enum('pending','completed') NOT NULL DEFAULT 'pending',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `emergencies`
--

CREATE TABLE `emergencies` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `magnitude` decimal(3,1) DEFAULT NULL,
  `municipality` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `countdown_seconds` int(11) DEFAULT 30,
  `status` varchar(20) DEFAULT 'active',
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `emergencies`
--

INSERT INTO `emergencies` (`id`, `type`, `magnitude`, `municipality`, `message`, `countdown_seconds`, `status`, `started_at`, `expires_at`) VALUES
(1, 'storm', 5.4, 'Prizren', 'ALARM METEOROLOGJIK (Rrezik i Kuq): Stuhi e rëndë dhe erëra të forta po afrohen në komunë! Largohuni nga rruga dhe strehohuni menjëherë në hapësira të mbyllura!', 30, 'archived', '2026-05-22 14:48:50', NULL),
(2, 'earthquake', 5.4, 'All', 'ALARM: Pas pak sekondave pritet goditje tërmeti në Kosovë! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!', 30, 'archived', '2026-05-22 14:55:11', NULL),
(3, 'storm', 5.4, 'Prizren', 'ALARM METEOROLOGJIK (Rrezik i Kuq): Stuhi e rëndë dhe erëra të forta po afrohen në komunë! Largohuni nga rruga dhe strehohuni menjëherë në hapësira të mbyllura!', 30, 'archived', '2026-05-22 15:20:40', NULL),
(4, 'storm', 5.4, 'All', 'ALARM METEOROLOGJIK (Rrezik i Kuq): Stuhi e rëndë dhe erëra të forta po afrohen në komunë! Largohuni nga rruga dhe strehohuni menjëherë në hapësira të mbyllura!', 30, 'archived', '2026-05-22 15:20:44', NULL),
(5, 'earthquake', 5.4, 'All', 'ALARM: Pas pak sekondave pritet goditje tërmeti në Kosovë! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!', 30, 'archived', '2026-05-22 15:45:51', NULL),
(6, 'storm', 5.4, 'All', 'ALARM METEOROLOGJIK (Rrezik i Kuq): Stuhi e rëndë dhe erëra të forta po afrohen në komunë! Largohuni nga rruga dhe strehohuni menjëherë në hapësira të mbyllura!', 30, 'archived', '2026-05-22 15:47:49', NULL),
(7, 'earthquake', 5.4, 'All', 'ALARM: Pas pak sekondave pritet goditje tërmeti në Kosovë! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!', 30, 'archived', '2026-05-22 15:51:11', NULL),
(8, 'earthquake', 5.4, 'All', 'ALARM: Pas pak sekondave pritet goditje tërmeti në Kosovë! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!', 30, 'archived', '2026-05-22 15:56:19', NULL),
(9, 'earthquake', 5.4, 'All', 'ALARM: Pas pak sekondave pritet goditje tërmeti në Kosovë! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!', 30, 'archived', '2026-05-22 19:02:10', NULL),
(10, 'earthquake', 5.4, 'All', 'ALARM: Pas pak sekondave pritet goditje tërmeti në Kosovë! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!', 30, 'archived', '2026-05-22 19:21:23', NULL),
(11, 'earthquake', 5.4, 'All', 'ALARM: Pas pak sekondave pritet goditje tërmeti në Kosovë! Ruani qetësinë, futuni nën tavolinë dhe largohuni nga dritaret!', 30, 'archived', '2026-05-22 21:46:38', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `life_events`
--

CREATE TABLE `life_events` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `category` enum('citizen','business') NOT NULL DEFAULT 'citizen',
  `trigger_type` enum('age','expiry','date_match') NOT NULL,
  `trigger_value` int(11) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `life_events`
--

INSERT INTO `life_events` (`id`, `title`, `description`, `category`, `trigger_type`, `trigger_value`, `status`, `created_at`) VALUES
(1, 'Gati për të mbushur 18 vjet (Të drejtat & Detyrimet)', 'Sistemi ka detektuar që së shpejti mbushni 18 vjet. Kjo do të thotë që fitoni të drejtën e votës dhe duhet të pajiseni me Letërnjoftim të Republikës së Kosovës.', 'citizen', 'age', 18, 'active', '2026-05-22 01:38:09'),
(2, 'Skadimi i Letërnjoftimit', 'Letërnjoftimi juaj skadon pas më pak se 30 ditësh. Ju lutemi të filloni procedurat e përtëritjes për të shmangur gjobat dhe pamundësinë e shërbimeve.', 'citizen', 'expiry', 30, 'active', '2026-05-22 01:38:09'),
(3, 'Hapja e Biznesit të Ri (Regjistrimi në ARBK)', 'Sistemi ka marrë të dhënat që keni regjistruar një biznes të ri. Ju duhet të kryeni disa obligime fillestare tatimore dhe administrative.', 'business', 'date_match', 0, 'active', '2026-05-22 01:38:09'),
(4, 'Përgatitja për Pensionim (Mosha 65 vjet)', 'Ju po i afroheni moshës së pensionimit. Ky udhëzues ju ndihmon të aplikoni për pensionin bazë të moshës në Kosovë.', 'citizen', 'age', 65, 'active', '2026-05-22 01:38:09'),
(5, 'Lindja e Fëmijës (Shtesat e Fëmijëve)', 'Sistemi ka regjistruar lindjen e fëmijës tuaj. Ju sugjerojmë të aplikoni menjëherë për shtesat e fëmijëve shtetërore.', 'citizen', 'date_match', 0, 'active', '2026-05-22 12:46:14'),
(6, 'Diplomimi (Udhëzuesi i Karrierës dhe Taksave)', 'Urime diplomimin! Këtu do të gjeni pozita të hapura pune dhe udhëzuesin e taksave të Kosovës për punën e parë.', 'citizen', 'date_match', 0, 'active', '2026-05-22 12:46:14');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `citizen_event_id` int(11) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `channel` enum('email','sms','system') NOT NULL DEFAULT 'system',
  `status` enum('sent','read','archived') NOT NULL DEFAULT 'sent',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `citizen_event_id`, `title`, `message`, `channel`, `status`, `sent_at`) VALUES
(107, 24, NULL, 'Mirësevini në e-Kosova Proaktive!', 'I/E nderuar Raes Zogaj,\n\nFaleminderit që përditësuat llogarinë tuaj shtetërore. Tani do të pranoni njoftime proaktive drejtpërdrejt në email-in tuaj.', 'system', 'sent', '2026-05-22 22:38:41'),
(108, 24, NULL, 'Njoftim Automatik: Afati i Skadimit për Letërnjoftimi RKS', 'Dokumenti juaj \'Letërnjoftimi RKS\' me numër N39536711 skadon pas saktësisht 30 ditësh. Ju lutemi merrni masat e nevojshme. [green] [auto_alert:leternjoftimi:30]', 'email', 'sent', '2026-05-22 22:38:59'),
(109, 24, NULL, 'Njoftim Automatik: Afati i Skadimit për Pasaporta Biometrike RKS', 'Dokumenti juaj \'Pasaporta Biometrike RKS\' me numër P23100286 skadon pas saktësisht 15 ditësh. Ju lutemi merrni masat e nevojshme. [yellow] [auto_alert:pasaporta:15]', 'email', 'sent', '2026-05-22 22:39:01'),
(110, 24, NULL, 'Njoftim Automatik: Afati i Skadimit për Leja e Vozitjes', 'Dokumenti juaj \'Leja e Vozitjes\' me numër L96111848 skadon pas saktësisht 7 ditësh. Ju lutemi merrni masat e nevojshme. [red] [auto_alert:leja_kerrit:7]', 'email', 'sent', '2026-05-22 22:39:02'),
(111, 24, NULL, 'Njoftim Automatik: Afati i Skadimit për Regjistrimi i Automjetit', 'Dokumenti juaj \'Regjistrimi i Automjetit\' me numër 91-725-KS skadon pas saktësisht 1 ditësh. Ju lutemi merrni masat e nevojshme. [red_flash] [auto_alert:regjistrimi_kerrit:1]', 'email', 'sent', '2026-05-22 22:39:04');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `personal_number` varchar(10) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_first_login` tinyint(4) DEFAULT 1,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `municipality` varchar(100) DEFAULT 'Prishtinë',
  `birth_date` date NOT NULL,
  `gender` enum('M','F') NOT NULL,
  `role` enum('admin','officer','citizen') NOT NULL DEFAULT 'citizen',
  `id_expiry_date` date DEFAULT NULL,
  `business_registration_date` date DEFAULT NULL,
  `business_name` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `parent_id`, `personal_number`, `email`, `password`, `is_first_login`, `full_name`, `phone`, `municipality`, `birth_date`, `gender`, `role`, `id_expiry_date`, `business_registration_date`, `business_name`, `created_at`) VALUES
(1, NULL, '1000000001', 'admin@prokosova.rks-gov.net', '$2y$10$hDqkVwJc51C6E0ZRB9nmhu8PNvij691ngnhvZd8IYD6BCcDK/0Tvi', 0, 'Admin ProKosova', '+38344111222', 'Prishtinë', '1985-01-01', 'M', 'admin', '2030-01-01', NULL, NULL, '2026-05-22 01:38:09'),
(24, NULL, '1234567891', 'raeszogaj@gmail.com', '$2y$10$83wuoUjBqhIMLuV4YRox4ePj5uTSp0V.56.EpL4kcyFtB.vie2mmK', 0, 'Raes Zogaj', '+38349589509', 'Prizren', '2007-02-07', 'M', 'citizen', '2028-02-23', NULL, NULL, '2026-05-22 22:38:03');

-- --------------------------------------------------------

--
-- Table structure for table `user_documents`
--

CREATE TABLE `user_documents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `document_type` varchar(50) NOT NULL,
  `document_name` varchar(100) NOT NULL,
  `document_number` varchar(50) DEFAULT NULL,
  `expiry_date` date NOT NULL,
  `status` varchar(20) DEFAULT 'active',
  `additional_info` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_documents`
--

INSERT INTO `user_documents` (`id`, `user_id`, `document_type`, `document_name`, `document_number`, `expiry_date`, `status`, `additional_info`, `created_at`) VALUES
(99, 24, 'leternjoftimi', 'Letërnjoftimi RKS', 'N39536711', '2026-06-22', 'Active', 'Republika e Kosovës (Vlefshmëria 5-Vjeçare)', '2026-05-22 22:38:45'),
(100, 24, 'pasaporta', 'Pasaporta Biometrike RKS', 'P23100286', '2026-06-07', 'Active', 'Biometrike (Vlefshmëria 10-Vjeçare)', '2026-05-22 22:38:45'),
(101, 24, 'leja_kerrit', 'Leja e Vozitjes', 'L96111848', '2026-05-30', 'Active', 'Kategoria B (Vlefshmëria 10-Vjeçare)', '2026-05-22 22:38:45'),
(102, 24, 'regjistrimi_kerrit', 'Regjistrimi i Automjetit', '91-725-KS', '2026-05-24', 'Active', 'Automjeti personal (Cikli 1-Vjeçar)', '2026-05-22 22:38:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `action_steps`
--
ALTER TABLE `action_steps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `citizen_events`
--
ALTER TABLE `citizen_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `citizen_steps`
--
ALTER TABLE `citizen_steps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `citizen_event_id` (`citizen_event_id`),
  ADD KEY `step_id` (`step_id`);

--
-- Indexes for table `emergencies`
--
ALTER TABLE `emergencies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `life_events`
--
ALTER TABLE `life_events`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `citizen_event_id` (`citizen_event_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_number` (`personal_number`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_user_parent` (`parent_id`);

--
-- Indexes for table `user_documents`
--
ALTER TABLE `user_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `action_steps`
--
ALTER TABLE `action_steps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `citizen_events`
--
ALTER TABLE `citizen_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `citizen_steps`
--
ALTER TABLE `citizen_steps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `emergencies`
--
ALTER TABLE `emergencies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `life_events`
--
ALTER TABLE `life_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=112;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `user_documents`
--
ALTER TABLE `user_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `action_steps`
--
ALTER TABLE `action_steps`
  ADD CONSTRAINT `action_steps_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `life_events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `citizen_events`
--
ALTER TABLE `citizen_events`
  ADD CONSTRAINT `citizen_events_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citizen_events_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `life_events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `citizen_steps`
--
ALTER TABLE `citizen_steps`
  ADD CONSTRAINT `citizen_steps_ibfk_1` FOREIGN KEY (`citizen_event_id`) REFERENCES `citizen_events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citizen_steps_ibfk_2` FOREIGN KEY (`step_id`) REFERENCES `action_steps` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`citizen_event_id`) REFERENCES `citizen_events` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_parent` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_documents`
--
ALTER TABLE `user_documents`
  ADD CONSTRAINT `user_documents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
