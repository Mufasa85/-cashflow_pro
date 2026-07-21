-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jul 21, 2026 at 11:03 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `cashflow_pro`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int NOT NULL,
  `nom` varchar(50) NOT NULL,
  `type` enum('Entrée','Sortie','Les deux') DEFAULT 'Les deux',
  `couleur` varchar(7) DEFAULT '#6c757d',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `nom`, `type`, `couleur`, `created_at`) VALUES
(1, 'Alimentation', 'Sortie', '#e74c3c', '2026-07-21 22:56:57'),
(2, 'Transport', 'Sortie', '#f39c12', '2026-07-21 22:56:57'),
(3, 'Salaire', 'Entrée', '#27ae60', '2026-07-21 22:56:57'),
(4, 'Vente', 'Entrée', '#2980b9', '2026-07-21 22:56:57'),
(5, 'Fournitures', 'Sortie', '#8e44ad', '2026-07-21 22:56:57'),
(6, 'Loyer', 'Sortie', '#c0392b', '2026-07-21 22:56:57'),
(7, 'Services', 'Les deux', '#7f8c8d', '2026-07-21 22:56:57'),
(8, 'Autre', 'Les deux', '#34495e', '2026-07-21 22:56:57');

-- --------------------------------------------------------

--
-- Table structure for table `dettes`
--

CREATE TABLE `dettes` (
  `id` int NOT NULL,
  `personne_id` int NOT NULL,
  `montant_initial` decimal(12,2) NOT NULL,
  `montant_restant` decimal(12,2) NOT NULL,
  `description` text,
  `statut` enum('en_cours','remboursee','annulee') DEFAULT 'en_cours',
  `date_pret` date NOT NULL,
  `date_echeance` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `groupes`
--

CREATE TABLE `groupes` (
  `id` int NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `groupes_membres`
--

CREATE TABLE `groupes_membres` (
  `id` int NOT NULL,
  `groupe_id` int NOT NULL,
  `user_id` int NOT NULL,
  `role_groupe` enum('chef','sous_chef','caissier') NOT NULL,
  `date_affectation` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `attempted_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `success` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `ip_address`, `email`, `attempted_at`, `success`) VALUES
(1, '127.0.0.1', 'randy@gmail.com', '2026-07-21 22:59:18', 1);

-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personnes`
--

CREATE TABLE `personnes` (
  `id` int NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` varchar(100) DEFAULT NULL,
  `type_personne` enum('client','fournisseur','autre') DEFAULT 'client',
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `remboursements`
--

CREATE TABLE `remboursements` (
  `id` int NOT NULL,
  `dette_id` int NOT NULL,
  `montant` decimal(12,2) NOT NULL,
  `date_remboursement` date NOT NULL,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `cle` varchar(100) NOT NULL,
  `valeur` text,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`cle`, `valeur`, `updated_at`) VALUES
('app_name', 'TrunCash', '2026-07-21 22:56:57'),
('contact_email', '', '2026-07-21 22:56:57'),
('devise', 'FC', '2026-07-21 22:56:57'),
('organisation', '', '2026-07-21 22:56:57');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int NOT NULL,
  `type` enum('Entrée','Sortie') NOT NULL,
  `personne_id` int NOT NULL,
  `groupe_id` int DEFAULT NULL,
  `categorie_id` int DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `notes` text,
  `amount` decimal(12,2) NOT NULL,
  `dates` date NOT NULL,
  `motif` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `passwords` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `passwords`, `email`, `role`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@cashflow.com', 'admin', '2026-07-21 22:56:57', '2026-07-21 22:56:57'),
(2, 'randy', '$2y$10$vl3U3fMiHfKAMj4kL9eXtO3KJhUzwgCRCwXTQak3H.ip06Q7AAMFu', 'randy@gmail.com', 'admin', '2026-07-21 22:59:13', '2026-07-21 22:59:13');

-- --------------------------------------------------------

--
-- Stand-in structure for view `vue_categories`
-- (See below for the actual view)
--
CREATE TABLE `vue_categories` (
`montant` decimal(34,2)
,`nom` varchar(50)
,`nombre` bigint
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vue_dettes`
-- (See below for the actual view)
--
CREATE TABLE `vue_dettes` (
`nombre_dettes` bigint
,`total_dettes` decimal(34,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vue_personnes`
-- (See below for the actual view)
--
CREATE TABLE `vue_personnes` (
`id` int
,`montant` decimal(34,2)
,`name` varchar(255)
,`transactions` bigint
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vue_remboursements`
-- (See below for the actual view)
--
CREATE TABLE `vue_remboursements` (
`nombre_remboursements` bigint
,`total_rembourse` decimal(34,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vue_solde_general`
-- (See below for the actual view)
--
CREATE TABLE `vue_solde_general` (
`solde` decimal(35,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vue_total_entrees`
-- (See below for the actual view)
--
CREATE TABLE `vue_total_entrees` (
`nombre_transactions` bigint
,`total_entrees` decimal(34,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vue_total_sorties`
-- (See below for the actual view)
--
CREATE TABLE `vue_total_sorties` (
`nombre_transactions` bigint
,`total_sorties` decimal(34,2)
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dettes`
--
ALTER TABLE `dettes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_dette_personne` (`personne_id`),
  ADD KEY `idx_dette_statut` (`statut`),
  ADD KEY `idx_dette_date` (`date_pret`);

--
-- Indexes for table `groupes`
--
ALTER TABLE `groupes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `groupes_membres`
--
ALTER TABLE `groupes_membres`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_membre_groupe` (`groupe_id`,`user_id`),
  ADD KEY `fk_gm_user` (`user_id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_login_ip` (`ip_address`),
  ADD KEY `idx_login_email` (`email`),
  ADD KEY `idx_login_time` (`attempted_at`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_user` (`user_id`),
  ADD KEY `idx_logs_action` (`action`),
  ADD KEY `idx_logs_date` (`created_at`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_password_token` (`token_hash`),
  ADD KEY `idx_password_user` (`user_id`);

--
-- Indexes for table `personnes`
--
ALTER TABLE `personnes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_personne_email` (`email`),
  ADD KEY `idx_personne_type` (`type_personne`);

--
-- Indexes for table `remboursements`
--
ALTER TABLE `remboursements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_remboursement_dette` (`dette_id`),
  ADD KEY `idx_remboursement_date` (`date_remboursement`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`cle`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_transaction_personne` (`personne_id`),
  ADD KEY `idx_transaction_groupe` (`groupe_id`),
  ADD KEY `idx_transaction_categorie` (`categorie_id`),
  ADD KEY `idx_transaction_type` (`type`),
  ADD KEY `idx_transaction_date` (`dates`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_username` (`username`),
  ADD KEY `idx_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `dettes`
--
ALTER TABLE `dettes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `groupes`
--
ALTER TABLE `groupes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `groupes_membres`
--
ALTER TABLE `groupes_membres`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `personnes`
--
ALTER TABLE `personnes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `remboursements`
--
ALTER TABLE `remboursements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

-- --------------------------------------------------------

--
-- Structure for view `vue_categories`
--
DROP TABLE IF EXISTS `vue_categories`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_categories`  AS SELECT `c`.`nom` AS `nom`, count(`t`.`id`) AS `nombre`, ifnull(sum(`t`.`amount`),0) AS `montant` FROM (`categories` `c` left join `transactions` `t` on((`c`.`id` = `t`.`categorie_id`))) GROUP BY `c`.`id`, `c`.`nom` ;

-- --------------------------------------------------------

--
-- Structure for view `vue_dettes`
--
DROP TABLE IF EXISTS `vue_dettes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_dettes`  AS SELECT count(0) AS `nombre_dettes`, ifnull(sum(`dettes`.`montant_restant`),0) AS `total_dettes` FROM `dettes` WHERE (`dettes`.`statut` = 'en_cours') ;

-- --------------------------------------------------------

--
-- Structure for view `vue_personnes`
--
DROP TABLE IF EXISTS `vue_personnes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_personnes`  AS SELECT `p`.`id` AS `id`, `p`.`name` AS `name`, count(`t`.`id`) AS `transactions`, ifnull(sum(`t`.`amount`),0) AS `montant` FROM (`personnes` `p` left join `transactions` `t` on((`p`.`id` = `t`.`personne_id`))) GROUP BY `p`.`id`, `p`.`name` ;

-- --------------------------------------------------------

--
-- Structure for view `vue_remboursements`
--
DROP TABLE IF EXISTS `vue_remboursements`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_remboursements`  AS SELECT count(0) AS `nombre_remboursements`, ifnull(sum(`remboursements`.`montant`),0) AS `total_rembourse` FROM `remboursements` ;

-- --------------------------------------------------------

--
-- Structure for view `vue_solde_general`
--
DROP TABLE IF EXISTS `vue_solde_general`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_solde_general`  AS SELECT ((select ifnull(sum(`transactions`.`amount`),0) from `transactions` where (`transactions`.`type` = 'Entrée')) - (select ifnull(sum(`transactions`.`amount`),0) from `transactions` where (`transactions`.`type` = 'Sortie'))) AS `solde` ;

-- --------------------------------------------------------

--
-- Structure for view `vue_total_entrees`
--
DROP TABLE IF EXISTS `vue_total_entrees`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_total_entrees`  AS SELECT count(0) AS `nombre_transactions`, ifnull(sum(`transactions`.`amount`),0) AS `total_entrees` FROM `transactions` WHERE (`transactions`.`type` = 'Entrée') ;

-- --------------------------------------------------------

--
-- Structure for view `vue_total_sorties`
--
DROP TABLE IF EXISTS `vue_total_sorties`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_total_sorties`  AS SELECT count(0) AS `nombre_transactions`, ifnull(sum(`transactions`.`amount`),0) AS `total_sorties` FROM `transactions` WHERE (`transactions`.`type` = 'Sortie') ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `dettes`
--
ALTER TABLE `dettes`
  ADD CONSTRAINT `fk_dette_personne` FOREIGN KEY (`personne_id`) REFERENCES `personnes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `groupes_membres`
--
ALTER TABLE `groupes_membres`
  ADD CONSTRAINT `fk_gm_groupe` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_gm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_password_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `remboursements`
--
ALTER TABLE `remboursements`
  ADD CONSTRAINT `fk_remboursement_dette` FOREIGN KEY (`dette_id`) REFERENCES `dettes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transaction_categorie` FOREIGN KEY (`categorie_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transaction_groupe` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transaction_personne` FOREIGN KEY (`personne_id`) REFERENCES `personnes` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
