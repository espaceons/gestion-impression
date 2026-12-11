-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : ven. 11 déc. 2026 à 14:58
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestion_impression`
--

-- --------------------------------------------------------

--
-- Structure de la table `demandes_impression`
--

CREATE TABLE `demandes_impression` (
  `id` int(11) NOT NULL,
  `demandeur_id` int(11) NOT NULL,
  `imprimeur_id` int(11) DEFAULT NULL,
  `type_code` varchar(30) NOT NULL,
  `mode_couleur` enum('nb','couleur') NOT NULL DEFAULT 'nb',
  `recto_verso` tinyint(1) NOT NULL DEFAULT 0,
  `avec_page_garde` tinyint(1) NOT NULL DEFAULT 0,
  `mode_garde` enum('aucune','laser','encre','photo','plastifiee') NOT NULL DEFAULT 'aucune',
  `pages_interieures` int(11) NOT NULL DEFAULT 1,
  `nb_pages` int(11) NOT NULL,
  `nb_exemplaires` int(11) NOT NULL DEFAULT 1,
  `cout_estime` decimal(10,3) NOT NULL,
  `delai_estime_heures` decimal(6,2) NOT NULL,
  `fichier_nom_original` varchar(255) NOT NULL,
  `fichier_stocke` varchar(255) NOT NULL,
  `fichier_garde_nom_original` varchar(255) DEFAULT NULL,
  `fichier_garde_stocke` varchar(255) DEFAULT NULL,
  `statut` enum('en_attente','acceptee','refusee','imprimee') NOT NULL DEFAULT 'en_attente',
  `commentaire_imprimeur` text DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `date_traitement` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `demandes_impression`
--

INSERT INTO `demandes_impression` (`id`, `demandeur_id`, `imprimeur_id`, `type_code`, `mode_couleur`, `recto_verso`, `avec_page_garde`, `mode_garde`, `pages_interieures`, `nb_pages`, `nb_exemplaires`, `cout_estime`, `delai_estime_heures`, `fichier_nom_original`, `fichier_stocke`, `fichier_garde_nom_original`, `fichier_garde_stocke`, `statut`, `commentaire_imprimeur`, `date_creation`, `date_traitement`) VALUES
(1, 4, 3, 'A4', 'couleur', 1, 0, 'aucune', 1, 10, 1, 3.150, 0.51, '0303302_003.pdf', 'f4efc562df2ccfb7c83a997cc470b4f3.pdf', NULL, NULL, 'imprimee', NULL, '2026-12-11 10:36:43', '2026-12-11 14:25:38'),
(2, 4, 3, 'A4', 'nb', 1, 0, 'aucune', 1, 10, 50, 36.000, 0.92, 'recepisse-223129.pdf', '49bf2503745c576f4756a5208a1c8ff2.pdf', NULL, NULL, 'imprimee', NULL, '2026-12-11 10:38:17', '2026-12-11 14:25:32'),
(3, 4, 3, 'A4', 'couleur', 1, 1, 'plastifiee', 93, 94, 15, 452.925, 3.46, '0303302_003 (1).pdf', 'c59de11e46f6e625ec3425e57e946acf.pdf', NULL, NULL, 'imprimee', NULL, '2026-12-11 14:24:03', '2026-12-11 14:25:18'),
(4, 4, 3, 'A5', 'couleur', 1, 1, 'plastifiee', 19, 20, 100, 466.200, 13.77, 'PDFsam_merge.pdf', '6b00da88eea1224c73d57a1b65bf28c7.pdf', NULL, NULL, 'refusee', 'hhhhh', '2026-12-11 14:31:14', '2026-12-11 14:31:32'),
(5, 4, 3, 'A4', 'couleur', 1, 1, 'plastifiee', 93, 94, 10, 301.950, 2.48, '0303302_003 _1_.pdf', '62d77d2077fe8fb0e0a2e0b4a38ef1dd.pdf', 'ardoise.jpg', '80a02775f56b36b7ebe386c34c45edc5.jpg', 'acceptee', NULL, '2026-12-11 14:40:51', '2026-12-11 14:41:21');

-- --------------------------------------------------------

--
-- Structure de la table `types_impression`
--

CREATE TABLE `types_impression` (
  `id` int(11) NOT NULL,
  `code` varchar(30) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prix_nb_page` decimal(10,3) NOT NULL,
  `prix_couleur_page` decimal(10,3) NOT NULL,
  `frais_finition` decimal(10,3) NOT NULL DEFAULT 0.000,
  `vitesse_par_heure` int(11) NOT NULL DEFAULT 500,
  `delai_base_heures` decimal(4,1) NOT NULL DEFAULT 1.0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `types_impression`
--

INSERT INTO `types_impression` (`id`, `code`, `nom`, `prix_nb_page`, `prix_couleur_page`, `frais_finition`, `vitesse_par_heure`, `delai_base_heures`) VALUES
(1, 'A4', 'Impression A4', 0.080, 0.080, 0.020, 100, 0.5),
(2, 'A5', 'Impression A5', 0.050, 0.220, 0.000, 1500, 0.5),
(3, 'ENVELOPPE', 'Impression sur enveloppe', 0.150, 0.450, 0.050, 500, 1.0),
(4, 'LIVRE', 'Impression livre', 0.070, 0.300, 3.500, 350, 4.0),
(5, 'CARNET', 'Impression carnet de notes', 0.060, 0.250, 2.000, 450, 2.5);

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('demandeur','imprimeur') NOT NULL DEFAULT 'demandeur'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `nom`, `email`, `mot_de_passe`, `role`) VALUES
(1, 'Ali Demandeur', 'demandeur@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'demandeur'),
(2, 'Karim Imprimeur', 'imprimeur@test.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'imprimeur'),
(3, 'samir', 'smrjemaa@gmail.com', '$2y$10$h02R4d9bFVILMP08fJbO.uOPIN98ZVao7GgerTfQxGA8B.lzPNNY6', 'imprimeur'),
(4, 'ali', 'ali@gmail.com', '$2y$10$vbJY1KLOkbRam2YpnSFjuO91cIVEjVz18W1iK5qJmH5QkaC6YnOAK', 'demandeur');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `demandes_impression`
--
ALTER TABLE `demandes_impression`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_demande_demandeur` (`demandeur_id`),
  ADD KEY `fk_demande_imprimeur` (`imprimeur_id`),
  ADD KEY `fk_demande_type` (`type_code`);

--
-- Index pour la table `types_impression`
--
ALTER TABLE `types_impression`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `demandes_impression`
--
ALTER TABLE `demandes_impression`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `types_impression`
--
ALTER TABLE `types_impression`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `demandes_impression`
--
ALTER TABLE `demandes_impression`
  ADD CONSTRAINT `fk_demande_demandeur` FOREIGN KEY (`demandeur_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_demande_imprimeur` FOREIGN KEY (`imprimeur_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_demande_type` FOREIGN KEY (`type_code`) REFERENCES `types_impression` (`code`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
