-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : dim. 17 mai 2026 à 02:35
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
-- Base de données : `domiserv`
--

DELIMITER $$
--
-- Procédures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `update_search_index` ()   BEGIN
    -- Vider l'index existant
    TRUNCATE TABLE search_index;
    
    -- 1. Indexer les spécialités
    INSERT INTO search_index (source_type, source_id, search_term, search_keywords, service_nom, specialite_nom, est_actif)
    SELECT 
        'specialite',
        sp.id,
        LOWER(sp.nom),
        CONCAT_WS(' ', LOWER(sp.nom), LOWER(s.nom), LOWER(sp.description)),
        s.nom,
        sp.nom,
        sp.est_actif
    FROM specialites sp
    JOIN services s ON sp.service_id = s.id
    WHERE sp.est_actif = 1;
    
    -- 2. Indexer les services
    INSERT INTO search_index (source_type, source_id, search_term, search_keywords, service_nom, est_actif)
    SELECT 
        'service',
        s.id,
        LOWER(s.nom),
        CONCAT_WS(' ', LOWER(s.nom), LOWER(s.description)),
        s.nom,
        s.est_actif
    FROM services s
    WHERE s.est_actif = 1;
    
    -- 3. Indexer les annonces
    INSERT INTO search_index (source_type, source_id, search_term, search_keywords, service_nom, specialite_nom, wilaya, tarif, type_annonce, est_actif)
    SELECT 
        'annonce',
        a.id,
        LOWER(CONCAT_WS(' ', COALESCE(sp.nom, ''), COALESCE(s.nom, ''), a.wilaya)),
        CONCAT_WS(' ', 
            LOWER(COALESCE(sp.nom, '')),
            LOWER(COALESCE(s.nom, '')),
            LOWER(a.wilaya),
            LOWER(a.commune),
            CAST(a.tarif AS CHAR),
            a.experience
        ),
        s.nom,
        sp.nom,
        a.wilaya,
        a.tarif,
        a.type,
        a.est_active
    FROM annonces a
    LEFT JOIN services s ON a.service_id = s.id
    LEFT JOIN specialites sp ON a.specialite_id = sp.id
    WHERE a.est_active = 1;
    
END$$

--
-- Fonctions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `search_domiserv` (`search_query` VARCHAR(255)) RETURNS LONGTEXT CHARSET utf8mb4 COLLATE utf8mb4_bin DETERMINISTIC BEGIN
    DECLARE result JSON;
    DECLARE clean_query VARCHAR(255);
    
    SET clean_query = LOWER(TRIM(search_query));
    
    SELECT JSON_ARRAYAGG(
        JSON_OBJECT(
            'type', si.source_type,
            'id', si.source_id,
            'service_nom', si.service_nom,
            'specialite_nom', si.specialite_nom,
            'wilaya', si.wilaya,
            'tarif', si.tarif,
            'type_annonce', si.type_annonce,
            'score', MATCH(si.search_keywords) AGAINST(clean_query IN NATURAL LANGUAGE MODE)
        )
    ) INTO result
    FROM search_index si
    WHERE si.est_actif = 1
        AND (
            si.search_term LIKE CONCAT('%', clean_query, '%')
            OR MATCH(si.search_keywords) AGAINST(clean_query IN NATURAL LANGUAGE MODE)
        )
    ORDER BY 
        CASE 
            WHEN si.source_type = 'specialite' THEN 1
            WHEN si.source_type = 'service' THEN 2
            ELSE 3
        END,
        MATCH(si.search_keywords) AGAINST(clean_query IN NATURAL LANGUAGE MODE) DESC
    LIMIT 20;
    
    RETURN COALESCE(result, JSON_ARRAY());
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `annonces`
--

CREATE TABLE `annonces` (
  `id` int(11) NOT NULL,
  `utilisateur_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `specialite_id` int(11) NOT NULL,
  `type` enum('offre','demande') NOT NULL,
  `experience` enum('Débutant','Intermédiaire','Expert') NOT NULL,
  `tarif` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `wilaya` varchar(50) NOT NULL,
  `commune` varchar(100) NOT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `date_modification` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `est_active` tinyint(4) DEFAULT 1,
  `est_confirme` tinyint(4) DEFAULT 0,
  `vues` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `annonces`
--

INSERT INTO `annonces` (`id`, `utilisateur_id`, `service_id`, `specialite_id`, `type`, `experience`, `tarif`, `description`, `photo`, `wilaya`, `commune`, `date_creation`, `date_modification`, `est_active`, `est_confirme`, `vues`) VALUES
(12, 42, 8, 27, 'offre', 'Expert', 9.00, NULL, NULL, 'Djelfa', 'Messaad', '2026-05-06 08:38:15', NULL, 1, 0, 0),
(13, 45, 5, 18, 'demande', 'Intermédiaire', 676767.00, NULL, NULL, 'Bordj Bou Arreridj', 'Bordj Ghedir', '2026-05-07 09:16:22', NULL, 1, 0, 0),
(14, 47, 1, 2, 'offre', 'Intermédiaire', 67.00, NULL, NULL, 'Constantine', 'Zighoud Youcef', '2026-05-07 09:19:16', NULL, 1, 0, 0),
(15, 45, 5, 18, 'demande', 'Débutant', 89898.00, NULL, NULL, 'Djanet', 'Tin Alkoum', '2026-05-07 09:33:16', NULL, 1, 0, 0),
(18, 45, 1, 4, 'demande', '', 5666.00, NULL, NULL, 'Constantine', 'Zighoud Youcef', '2026-05-09 01:26:52', NULL, 1, 0, 0),
(20, 45, 3, 42, 'offre', 'Intermédiaire', 9000.00, '', NULL, 'Chlef', 'Sobha', '2026-05-09 04:41:16', '2026-05-11 09:42:43', 1, 0, 0),
(28, 1, 1, 1, 'offre', 'Débutant', 1500.00, NULL, NULL, 'Alger', '', '2026-05-09 20:42:38', NULL, 1, 0, 0),
(29, 1, 8, 26, 'offre', 'Débutant', 2000.00, NULL, NULL, 'Oran', '', '2026-05-09 20:42:38', NULL, 1, 0, 0),
(31, 47, 3, 12, 'demande', '', 8000.00, NULL, NULL, 'Constantine', 'Aïn Smara', '2026-05-12 09:03:52', NULL, 1, 0, 0),
(32, 47, 1, 4, 'demande', 'Intermédiaire', 3000.00, NULL, NULL, 'Boumerdes', 'Corso', '2026-05-12 20:33:06', NULL, 1, 0, 0),
(33, 47, 3, 46, 'demande', 'Intermédiaire', 40000.00, NULL, NULL, 'Blida', 'Mouzaia', '2026-05-12 20:34:15', NULL, 1, 0, 0),
(35, 52, 8, 29, 'offre', '', 4000.00, NULL, NULL, 'Batna', 'Batna', '2026-05-13 00:16:51', NULL, 1, 0, 0),
(36, 52, 8, 80, 'demande', 'Débutant', 3000.00, NULL, NULL, 'Annaba', 'Annaba', '2026-05-13 00:18:39', NULL, 1, 0, 0),
(37, 52, 8, 80, 'offre', '', 5000.00, NULL, NULL, 'Constantine', 'El Khroub', '2026-05-13 00:21:18', NULL, 1, 0, 0),
(38, 45, 7, 96, 'offre', '', 7878.00, NULL, NULL, 'Boumerdes', 'Dellys', '2026-05-15 00:14:02', NULL, 1, 0, 0),
(39, 45, 4, 54, 'offre', '', 9000.00, NULL, NULL, 'Constantine', 'El Khroub', '2026-05-15 00:45:21', NULL, 1, 0, 0),
(40, 45, 7, 107, 'offre', '', 80000.00, NULL, NULL, 'Constantine', 'El Khroub', '2026-05-15 08:30:52', NULL, 1, 0, 0),
(41, 55, 1, 4, 'offre', '', 2000.00, NULL, NULL, 'Bouira', 'Haizer', '2026-05-15 23:26:23', NULL, 1, 0, 0),
(43, 56, 6, 66, 'offre', '', 3200.00, NULL, NULL, 'Bouira', 'Sour El Ghozlane', '2026-05-16 05:26:25', NULL, 1, 0, 0);

-- --------------------------------------------------------

--
-- Structure de la table `candidatures`
--

CREATE TABLE `candidatures` (
  `id` int(11) NOT NULL,
  `annonce_id` int(11) NOT NULL,
  `candidat_id` int(11) NOT NULL,
  `statut` enum('en_attente','accepte','refuse','confirme') DEFAULT 'en_attente',
  `date_candidature` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mot_de_passe` varchar(255) DEFAULT NULL,
  `date_inscription` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `clients`
--

INSERT INTO `clients` (`id`, `nom`, `email`, `mot_de_passe`, `date_inscription`) VALUES
(1, 'Client Test', 'test@example.com', '', '2026-04-18 00:26:48');

-- --------------------------------------------------------

--
-- Structure de la table `commentaires_likes`
--

CREATE TABLE `commentaires_likes` (
  `id` int(11) NOT NULL,
  `commentaire_id` int(11) NOT NULL,
  `utilisateur_id` int(11) NOT NULL,
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `commentaires_likes`
--

INSERT INTO `commentaires_likes` (`id`, `commentaire_id`, `utilisateur_id`, `date_creation`) VALUES
(2, 9, 45, '2026-05-11 08:50:18'),
(8, 9, 47, '2026-05-16 23:52:56');

-- --------------------------------------------------------

--
-- Structure de la table `commentaires_reponses`
--

CREATE TABLE `commentaires_reponses` (
  `id` int(11) NOT NULL,
  `commentaire_parent_id` int(11) NOT NULL,
  `utilisateur_id` int(11) NOT NULL,
  `contenu` text NOT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `date_modification` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `communes`
--

CREATE TABLE `communes` (
  `id` int(11) NOT NULL,
  `wilaya_id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `communes`
--

INSERT INTO `communes` (`id`, `wilaya_id`, `nom`) VALUES
(458, 1, 'Adrar'),
(465, 1, 'Aoulef'),
(461, 1, 'In Zghmir'),
(463, 1, 'Ksar Kaddour'),
(467, 1, 'Oufrane'),
(460, 1, 'Reggane'),
(464, 1, 'Talmine'),
(459, 1, 'Tamest'),
(466, 1, 'Timokten'),
(462, 1, 'Tit'),
(468, 1, 'Zaouiet Kounta'),
(477, 2, 'Abou El Hassan'),
(471, 2, 'Beni Haoua'),
(473, 2, 'Boukadir'),
(469, 2, 'Chlef'),
(474, 2, 'Echatt'),
(475, 2, 'El Karimia'),
(472, 2, 'Oued Fodda'),
(478, 2, 'Ouled Ben Abdelkader'),
(476, 2, 'Sobha'),
(470, 2, 'Tenes'),
(480, 3, 'Aflou'),
(483, 3, 'Brida'),
(484, 3, 'El Ghicha'),
(482, 3, 'Gueltet Sidi Saad'),
(486, 3, 'Hassi R\'mel'),
(481, 3, 'Ksar El Hirane'),
(479, 3, 'Laghouat'),
(485, 3, 'Sidi Makhlouf'),
(488, 4, 'Ain Beida'),
(489, 4, 'Ain M\'lila'),
(493, 4, 'El Amiria'),
(490, 4, 'Fkirina'),
(487, 4, 'Oum El Bouaghi'),
(494, 4, 'Sigus'),
(491, 4, 'Souk Naamane'),
(492, 4, 'Zorg'),
(500, 5, 'Ain Touta'),
(498, 5, 'Arris'),
(496, 5, 'Barika'),
(495, 5, 'Batna'),
(501, 5, 'Boumia'),
(502, 5, 'Chemora'),
(497, 5, 'Merouana'),
(503, 5, 'N\'Gaous'),
(504, 5, 'Ouled Si Slimane'),
(499, 5, 'Tazoult'),
(514, 6, 'Akbou'),
(506, 6, 'Amizour'),
(512, 6, 'Aokas'),
(507, 6, 'Barbacha'),
(505, 6, 'Bejaia'),
(510, 6, 'Boukhelifa'),
(511, 6, 'El Kseur'),
(509, 6, 'Souk El Tenine'),
(513, 6, 'Taskriout'),
(508, 6, 'Tichy'),
(515, 7, 'Biskra'),
(521, 7, 'Doucen'),
(519, 7, 'El Kantara'),
(522, 7, 'El Othmania'),
(523, 7, 'M\'Chouneche'),
(517, 7, 'Ourlal'),
(518, 7, 'Sidi Khaled'),
(516, 7, 'Tolga'),
(520, 7, 'Zeribet El Oued'),
(527, 8, 'Abadla'),
(524, 8, 'Bechar'),
(525, 8, 'Beni Abbes'),
(526, 8, 'Kenadsa'),
(528, 8, 'Taghit'),
(529, 8, 'Timoudi'),
(530, 9, 'Blida'),
(531, 9, 'Boufarik'),
(532, 9, 'Bouinan'),
(537, 9, 'Chiffa'),
(533, 9, 'El Affroun'),
(539, 9, 'Larbaa'),
(538, 9, 'Meftah'),
(535, 9, 'Mouzaia'),
(534, 9, 'Oued El Alleug'),
(536, 9, 'Soumaa'),
(540, 10, 'Bouira'),
(543, 10, 'El Hachimia'),
(546, 10, 'Haizer'),
(545, 10, 'Kadiria'),
(542, 10, 'Lakhdaria'),
(541, 10, 'Souk El Khemis'),
(544, 10, 'Sour El Ghozlane'),
(547, 10, 'Taghzout'),
(551, 11, 'Abalessa'),
(552, 11, 'Idles'),
(549, 11, 'In Guezzam'),
(550, 11, 'In Salah'),
(548, 11, 'Tamanrasset'),
(556, 12, 'Bir El Ater'),
(555, 12, 'Cheria'),
(554, 12, 'El Kouif'),
(557, 12, 'Morsott'),
(559, 12, 'Negrine'),
(558, 12, 'Oum Ali'),
(553, 12, 'Tebessa'),
(568, 13, 'Chetouane'),
(562, 13, 'Ghazaouet'),
(566, 13, 'Hennaya'),
(561, 13, 'Maghnia'),
(567, 13, 'Mansourah'),
(563, 13, 'Nedroma'),
(569, 13, 'Ouled Mimoun'),
(564, 13, 'Remchi'),
(565, 13, 'Sebdou'),
(560, 13, 'Tlemcen'),
(572, 14, 'Frenda'),
(575, 14, 'Hamadia'),
(574, 14, 'Ksar Chellala'),
(573, 14, 'Mahdia'),
(576, 14, 'Mechraa Sfa'),
(577, 14, 'Oued Lilli'),
(571, 14, 'Sougueur'),
(570, 14, 'Tiaret'),
(579, 15, 'Azazga'),
(585, 15, 'Azeffoun'),
(580, 15, 'Boghni'),
(581, 15, 'Draa Ben Khedda'),
(586, 15, 'Iferhounène'),
(582, 15, 'Larbaâ Nath Irathen'),
(583, 15, 'Ouaguenoun'),
(584, 15, 'Tigzirt'),
(587, 15, 'Timizart'),
(578, 15, 'Tizi Ouzou'),
(588, 16, 'Alger Centre'),
(590, 16, 'Bab El Oued'),
(607, 16, 'Baba Hassen'),
(617, 16, 'Bachdjerrah'),
(615, 16, 'Baraki'),
(623, 16, 'Belouizdad'),
(596, 16, 'Ben Aknoun'),
(594, 16, 'Bir Mourad Raïs'),
(613, 16, 'Birkhadem'),
(591, 16, 'Bologhine'),
(618, 16, 'Bourouba'),
(598, 16, 'Bouzareah'),
(592, 16, 'Casbah'),
(599, 16, 'Cheraga'),
(600, 16, 'Dely Ibrahim'),
(608, 16, 'Douera'),
(609, 16, 'Draria'),
(610, 16, 'El Achour'),
(597, 16, 'El Biar'),
(601, 16, 'El Hammamet'),
(624, 16, 'El Madania'),
(619, 16, 'El Magharia'),
(625, 16, 'El Mouradia'),
(620, 16, 'Hussein Dey'),
(595, 16, 'Hydra'),
(611, 16, 'Khraicia'),
(621, 16, 'Kouba'),
(605, 16, 'Mahelma'),
(622, 16, 'Mohamed Belouizdad'),
(593, 16, 'Oued Koriche'),
(616, 16, 'Oued Smar'),
(602, 16, 'Ouled Fayet'),
(606, 16, 'Rahmania'),
(626, 16, 'Rais Hamidou'),
(612, 16, 'Saoula'),
(589, 16, 'Sidi M\'Hamed'),
(614, 16, 'Sidi Moussa'),
(603, 16, 'Staoueli'),
(604, 16, 'Zeralda'),
(628, 17, 'Aïn Oussera'),
(634, 17, 'Birine'),
(631, 17, 'Dar Chioukh'),
(627, 17, 'Djelfa'),
(633, 17, 'El Idrissia'),
(630, 17, 'Hassi Bahbah'),
(629, 17, 'Messaad'),
(632, 17, 'Zaccar'),
(638, 18, 'Chekfa'),
(640, 18, 'Djemaa Beni Habibi'),
(637, 18, 'El Milia'),
(635, 18, 'Jijel'),
(639, 18, 'Sidi Abdelaziz'),
(636, 18, 'Taher'),
(643, 19, 'Aïn Arnat'),
(645, 19, 'Aïn Azel'),
(647, 19, 'Beni Ourtilane'),
(644, 19, 'Bougaa'),
(642, 19, 'El Eulma'),
(646, 19, 'Hammam Guergour'),
(648, 19, 'Maoklane'),
(649, 19, 'Salah Bey'),
(641, 19, 'Setif'),
(652, 20, 'Doui Thabet'),
(654, 20, 'El Hassasna'),
(650, 20, 'Saida'),
(653, 20, 'Sidi Boubekeur'),
(651, 20, 'Youb'),
(656, 21, 'Azzaba'),
(660, 21, 'Beni Zid'),
(658, 21, 'Collo'),
(657, 21, 'El Harrouch'),
(655, 21, 'Skikda'),
(659, 21, 'Tamalous'),
(664, 22, 'Beni Saf'),
(663, 22, 'Mazouna'),
(665, 22, 'Sidi Ali Benyoub'),
(661, 22, 'Sidi Bel Abbes'),
(662, 22, 'Telagh'),
(671, 23, 'Aïn Berda'),
(666, 23, 'Annaba'),
(669, 23, 'Berrahal'),
(667, 23, 'El Bouni'),
(670, 23, 'El Hadjar'),
(668, 23, 'Sidi Amar'),
(676, 24, 'Bordj Sabath'),
(675, 24, 'Bou Hachana'),
(673, 24, 'Bouchegouf'),
(672, 24, 'Guelma'),
(674, 24, 'Hammam Debagh'),
(679, 25, 'Aïn Smara'),
(677, 25, 'Constantine'),
(678, 25, 'El Khroub'),
(681, 25, 'Ibn Badis'),
(680, 25, 'Zighoud Youcef'),
(683, 26, 'Berrouaghia'),
(686, 26, 'Chellalet El Adhaoura'),
(684, 26, 'Ksar El Boukhari'),
(682, 26, 'Medea'),
(685, 26, 'Tablat'),
(688, 27, 'Aïn Nouïssy'),
(691, 27, 'Bouguirat'),
(689, 27, 'Hassi Mameche'),
(687, 27, 'Mostaganem'),
(690, 27, 'Sidi Lakhdar'),
(693, 28, 'Bou Saada'),
(694, 28, 'Hammam Dhalaa'),
(695, 28, 'Magra'),
(692, 28, 'Msila'),
(696, 28, 'Sidi Aïssa'),
(702, 29, 'Bouhanifia'),
(697, 29, 'Mascara'),
(699, 29, 'Mohammadia'),
(700, 29, 'Oued Taria'),
(698, 29, 'Sig'),
(701, 29, 'Tizi'),
(707, 30, 'Hassi Messaoud'),
(705, 30, 'N\'Goussa'),
(703, 30, 'Ouargla'),
(704, 30, 'Rouissat'),
(706, 30, 'Sidi Khouiled'),
(714, 31, 'Aïn El Turk'),
(712, 31, 'Arzew'),
(713, 31, 'Bethioua'),
(710, 31, 'Bir El Djir'),
(716, 31, 'Bousfer'),
(717, 31, 'El Ançor'),
(709, 31, 'Es Senia'),
(715, 31, 'Mers El Kébir'),
(708, 31, 'Oran'),
(711, 31, 'Sidi Chahmi'),
(719, 32, 'Boualem'),
(720, 32, 'Brézina'),
(721, 32, 'Chellala'),
(718, 32, 'El Bayadh'),
(722, 32, 'Rogassa'),
(725, 33, 'Bordj El Houasse'),
(724, 33, 'Djanet'),
(723, 33, 'Illizi'),
(726, 33, 'In Amenas'),
(727, 34, 'Bordj Bou Arreridj'),
(731, 34, 'Bordj Ghedir'),
(729, 34, 'El Hamadia'),
(728, 34, 'Médjana'),
(730, 34, 'Ras El Oued'),
(735, 35, 'Boudouaou'),
(732, 35, 'Boumerdes'),
(733, 35, 'Corso'),
(736, 35, 'Dellys'),
(737, 35, 'Isser'),
(734, 35, 'Thenia'),
(742, 36, 'Aïn El Assel'),
(739, 36, 'Ben M\'hidi'),
(740, 36, 'Bouchegouf'),
(741, 36, 'El Kala'),
(738, 36, 'El Tarf'),
(744, 37, 'Oum El Assel'),
(743, 37, 'Tindouf'),
(746, 38, 'Bordj Bou Naâma'),
(747, 38, 'Lazharia'),
(748, 38, 'Theniet El Had'),
(745, 38, 'Tissemsilt'),
(751, 39, 'Debila'),
(749, 39, 'El Oued'),
(750, 39, 'Guermar'),
(753, 39, 'Mih Ouensa'),
(752, 39, 'Robbah'),
(755, 40, 'Babar'),
(756, 40, 'Chelia'),
(757, 40, 'El Hamma'),
(754, 40, 'Khenchela'),
(758, 40, 'Tamza'),
(763, 41, 'Heddada'),
(762, 41, 'M\'daourouch'),
(760, 41, 'Oum El Adhaim'),
(761, 41, 'Sedrata'),
(759, 41, 'Souk Ahras'),
(765, 42, 'Cherchell'),
(767, 42, 'Douaouda'),
(769, 42, 'Fouka'),
(766, 42, 'Hadjout'),
(768, 42, 'Koléa'),
(764, 42, 'Tipaza'),
(773, 43, 'Grarem Gouga'),
(770, 43, 'Mila'),
(774, 43, 'Rouached'),
(771, 43, 'Tadjenanet'),
(772, 43, 'Telerghma'),
(775, 44, 'Ain Defla'),
(779, 44, 'Djelida'),
(778, 44, 'El Attaf'),
(777, 44, 'Khemis Miliana'),
(776, 44, 'Miliana'),
(782, 45, 'Aïn Sefra'),
(783, 45, 'Assela'),
(781, 45, 'Mécheria'),
(784, 45, 'Moghrar'),
(780, 45, 'Naama'),
(785, 46, 'Ain Temouchent'),
(786, 46, 'Beni Saf'),
(788, 46, 'El Malah'),
(787, 46, 'Hammam Bou Hadjar'),
(789, 46, 'Oued Sabah'),
(792, 47, 'Berriane'),
(793, 47, 'Bounoura'),
(791, 47, 'El Menia'),
(790, 47, 'Ghardaia'),
(794, 47, 'Zelfana'),
(375, 48, 'Ammi Moussa'),
(380, 48, 'Belaassel Bouzagza'),
(379, 48, 'El Hamri'),
(381, 48, 'El Matmar'),
(374, 48, 'Mazouna'),
(377, 48, 'Mendès'),
(376, 48, 'Oued Rhiou'),
(372, 48, 'Relizane'),
(382, 48, 'Sidi M\'hamed Benali'),
(378, 48, 'Sidi Saada'),
(383, 48, 'Yellel'),
(373, 48, 'Zemmora'),
(800, 49, 'Ain Belkacem'),
(385, 49, 'Aougrout'),
(393, 49, 'Charouine'),
(386, 49, 'Deldoul'),
(390, 49, 'Ksar El Majaz'),
(801, 49, 'Mechri'),
(387, 49, 'Metarfa'),
(392, 49, 'Ouled Aïssa'),
(388, 49, 'Ouled Saïd'),
(802, 49, 'Tagdit'),
(391, 49, 'Talmine'),
(384, 49, 'Timimoun'),
(389, 49, 'Tinerkouk'),
(394, 50, 'Bordj Badji Mokhtar'),
(397, 50, 'Bordj El Houasse'),
(396, 50, 'In Khaloul'),
(395, 50, 'Timiaouine'),
(402, 51, 'Besbes'),
(400, 51, 'Bouzid'),
(401, 51, 'Douacen'),
(399, 51, 'Ech Chaïba'),
(398, 51, 'Ouled Djellal'),
(404, 51, 'Ras El Miad'),
(403, 51, 'Sidi Khaled'),
(405, 51, 'Trifaoui'),
(406, 52, 'Béni Abbès'),
(413, 52, 'Beni Ikhlef'),
(407, 52, 'El Ouata'),
(412, 52, 'Igli'),
(408, 52, 'Kerzaz'),
(415, 52, 'Ksar El Foukani'),
(414, 52, 'Moghrar'),
(410, 52, 'Ouled Khoudir'),
(411, 52, 'Tabelbala'),
(409, 52, 'Tamtert'),
(420, 53, 'El Barka'),
(417, 53, 'Foggaret Ezzoua'),
(421, 53, 'Hassi El Gara'),
(418, 53, 'In Ghar'),
(416, 53, 'In Salah'),
(419, 53, 'Tarakraft'),
(424, 54, 'In Aklil'),
(422, 54, 'In Guezzam'),
(425, 54, 'Laouni'),
(423, 54, 'Tin Zaouatine'),
(434, 55, 'Benaceur'),
(435, 55, 'Blidet Amor'),
(430, 55, 'El Guerrara'),
(427, 55, 'Megarine'),
(429, 55, 'Nefta'),
(432, 55, 'Sidi Slimane'),
(433, 55, 'Tebesbest'),
(431, 55, 'Temacine'),
(426, 55, 'Touggourt'),
(428, 55, 'Zaouia El Abidia'),
(439, 56, 'Adjahil'),
(438, 56, 'Bordj El Houasse'),
(436, 56, 'Djanet'),
(441, 56, 'Iherir'),
(440, 56, 'Tahifet'),
(437, 56, 'Tin Alkoum'),
(446, 57, 'Djamaa'),
(442, 57, 'El M\'Ghair'),
(829, 57, 'El Mghair'),
(445, 57, 'El Oued'),
(447, 57, 'M\'Rara'),
(443, 57, 'Oum Touyour'),
(449, 57, 'Sebkha'),
(444, 57, 'Sidi Khellil'),
(448, 57, 'Tendla'),
(454, 58, 'Bouhena'),
(455, 58, 'Bouirat'),
(456, 58, 'El Goléa'),
(450, 58, 'El Meniaa'),
(453, 58, 'Guerara'),
(452, 58, 'Hassi Gara'),
(457, 58, 'Tait'),
(451, 58, 'Zelfana');

-- --------------------------------------------------------

--
-- Structure de la table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(11) NOT NULL,
  `prestation_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `date_debut` datetime DEFAULT current_timestamp(),
  `statut` enum('actif','ferme') DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `disponibilites`
--

CREATE TABLE `disponibilites` (
  `id` int(11) NOT NULL,
  `annonce_id` int(11) NOT NULL,
  `date_disponible` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `disponibilites`
--

INSERT INTO `disponibilites` (`id`, `annonce_id`, `date_disponible`) VALUES
(27, 12, '2026-05-07'),
(28, 12, '2026-05-08'),
(29, 13, '2026-05-07'),
(30, 13, '2026-05-15'),
(31, 14, '2026-05-09'),
(32, 14, '2026-05-23'),
(33, 15, '2026-05-08'),
(34, 15, '2026-05-09'),
(39, 18, '2026-05-01'),
(44, 20, '2026-05-15'),
(46, 31, '2026-05-01'),
(47, 32, '2026-05-08'),
(48, 33, '2026-05-15'),
(51, 35, '2026-05-05'),
(52, 35, '2026-05-20'),
(53, 35, '2026-05-06'),
(54, 35, '2026-05-07'),
(55, 35, '2026-05-08'),
(56, 36, '2026-05-05'),
(57, 36, '2026-05-06'),
(58, 36, '2026-05-08'),
(59, 36, '2026-05-07'),
(60, 36, '2026-05-01'),
(61, 36, '2026-06-07'),
(62, 36, '2026-06-06'),
(63, 37, '2026-05-06'),
(64, 38, '2026-05-21'),
(65, 39, '2026-05-02'),
(66, 40, '2026-05-03'),
(67, 41, '2026-05-08'),
(69, 43, '2026-05-17');

-- --------------------------------------------------------

--
-- Structure de la table `evaluations`
--

CREATE TABLE `evaluations` (
  `id` int(11) NOT NULL,
  `annonce_id` int(11) NOT NULL,
  `utilisateur_id` int(11) NOT NULL,
  `note` int(11) DEFAULT NULL,
  `commentaire` text DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `date_modification` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `evaluations`
--

INSERT INTO `evaluations` (`id`, `annonce_id`, `utilisateur_id`, `note`, `commentaire`, `date_creation`, `date_modification`) VALUES
(4, 14, 49, 1, '', '2026-05-07 12:15:37', NULL),
(6, 12, 45, 1, 'Commentaire de test', '2026-05-09 01:01:11', '2026-05-16 11:14:21'),
(9, 14, 47, 0, 'bien', '2026-05-09 19:45:57', '2026-05-09 19:46:10'),
(12, 41, 47, 3, 'bien', '2026-05-16 23:48:14', NULL),
(13, 28, 47, 3, 'ok', '2026-05-16 23:48:35', NULL),
(14, 15, 47, 4, 'bien', '2026-05-16 23:55:34', NULL),
(15, 13, 47, 5, 'merci', '2026-05-16 23:56:35', NULL),
(16, 14, 45, 3, 'bbb', '2026-05-17 00:44:34', NULL),
(17, 41, 45, 2, 'bieb', '2026-05-17 01:15:04', NULL),
(18, 28, 45, 4, 'bien', '2026-05-17 01:15:32', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `evaluations_temp`
--

CREATE TABLE `evaluations_temp` (
  `id` int(11) NOT NULL,
  `annonce_id` int(11) NOT NULL,
  `utilisateur_id` int(11) NOT NULL,
  `note` int(11) DEFAULT NULL,
  `commentaire` text DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `date_modification` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `evaluations_temp`
--

INSERT INTO `evaluations_temp` (`id`, `annonce_id`, `utilisateur_id`, `note`, `commentaire`, `date_creation`, `date_modification`) VALUES
(4, 14, 49, 1, '', '2026-05-07 12:15:37', NULL),
(5, 17, 45, 3, '', '2026-05-09 00:47:51', '2026-05-09 05:17:51'),
(6, 12, 45, 1, '', '2026-05-09 01:01:11', NULL),
(7, 14, 45, 2, '', '2026-05-09 01:02:20', '2026-05-09 19:32:31');

-- --------------------------------------------------------

--
-- Structure de la table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `expediteur_id` int(11) NOT NULL,
  `destinataire_id` int(11) NOT NULL,
  `annonce_id` int(11) DEFAULT NULL,
  `contenu` text NOT NULL,
  `est_lu` tinyint(4) DEFAULT 0,
  `date_envoi` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `messages`
--

INSERT INTO `messages` (`id`, `expediteur_id`, `destinataire_id`, `annonce_id`, `contenu`, `est_lu`, `date_envoi`) VALUES
(4, 45, 47, 14, 'bonjour', 1, '2026-05-07 09:19:59'),
(5, 45, 47, 14, 'bonjour', 1, '2026-05-07 09:20:21'),
(6, 45, 47, NULL, 'cv', 1, '2026-05-09 05:18:20'),
(7, 47, 45, NULL, 'jai vu to annoce', 1, '2026-05-09 05:25:55'),
(8, 45, 1, NULL, 'hi', 0, '2026-05-11 09:10:12'),
(9, 45, 45, NULL, 'hi', 1, '2026-05-12 08:23:43'),
(10, 47, 1, NULL, 'salem', 0, '2026-05-12 21:02:44'),
(11, 52, 42, NULL, 'salut comment on pourra discuter', 0, '2026-05-13 00:22:10'),
(12, 45, 52, NULL, 'coucou nada comment faire', 1, '2026-05-13 00:23:45'),
(13, 52, 47, NULL, 'salut comment faire pour fixer rdv', 1, '2026-05-13 00:27:00');

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `utilisateur_id` int(11) NOT NULL,
  `type` enum('nouvelle_annonce','evaluation','commentaire','message','candidature') NOT NULL,
  `contenu` text NOT NULL,
  `lien` varchar(255) DEFAULT NULL,
  `est_lue` tinyint(4) DEFAULT 0,
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `prestations`
--

CREATE TABLE `prestations` (
  `id` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `prix` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `prestations`
--

INSERT INTO `prestations` (`id`, `nom`, `description`, `prix`) VALUES
(1, 'Ménage classique', 'Nettoyage complet de votre domicile', 35.00),
(2, 'Repassage', 'Repassage de votre linge', 20.00),
(3, 'Jardinage', 'Tonte, taille et entretien du jardin', 45.00),
(4, 'Garde d\'enfants', 'Surveillance et activités avec vos enfants', 40.00);

-- --------------------------------------------------------

--
-- Structure de la table `reponses_likes`
--

CREATE TABLE `reponses_likes` (
  `id` int(11) NOT NULL,
  `reponse_id` int(11) NOT NULL,
  `utilisateur_id` int(11) NOT NULL,
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `search_index`
--

CREATE TABLE `search_index` (
  `id` int(11) NOT NULL,
  `source_type` enum('specialite','service','annonce') NOT NULL,
  `source_id` int(11) NOT NULL,
  `search_term` varchar(255) NOT NULL,
  `search_keywords` text NOT NULL,
  `service_nom` varchar(100) DEFAULT NULL,
  `specialite_nom` varchar(100) DEFAULT NULL,
  `wilaya` varchar(50) DEFAULT NULL,
  `tarif` decimal(10,2) DEFAULT NULL,
  `type_annonce` enum('offre','demande') DEFAULT NULL,
  `est_actif` tinyint(4) DEFAULT 1,
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `search_index`
--

INSERT INTO `search_index` (`id`, `source_type`, `source_id`, `search_term`, `search_keywords`, `service_nom`, `specialite_nom`, `wilaya`, `tarif`, `type_annonce`, `est_actif`, `date_creation`) VALUES
(1, 'specialite', 37, 'coiffeuse', 'coiffeuse beaute', 'beaute', 'Coiffeuse', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(2, 'specialite', 41, 'épilation', 'épilation beaute', 'beaute', 'Épilation', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(3, 'specialite', 39, 'manucure', 'manucure beaute', 'beaute', 'Manucure', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(4, 'specialite', 38, 'maquillage', 'maquillage beaute', 'beaute', 'Maquillage', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(5, 'specialite', 42, 'onglerie', 'onglerie beaute', 'beaute', 'Onglerie', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(6, 'specialite', 40, 'soins', 'soins beaute', 'beaute', 'Soins', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(7, 'specialite', 34, 'anglais', 'anglais cours', 'cours', 'Anglais', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(8, 'specialite', 36, 'chimie', 'chimie cours', 'cours', 'Chimie', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(9, 'specialite', 33, 'français', 'français cours', 'cours', 'Français', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(10, 'specialite', 32, 'maths', 'maths cours', 'cours', 'Maths', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(11, 'specialite', 35, 'physique', 'physique cours', 'cours', 'Physique', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(12, 'specialite', 31, 'soutien scolaire', 'soutien scolaire cours', 'cours', 'Soutien scolaire', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(13, 'specialite', 22, 'cuisine traditionnelle', 'cuisine traditionnelle cuisinier', 'cuisinier', 'Cuisine traditionnelle', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(14, 'specialite', 18, 'cuisinier', 'cuisinier cuisinier', 'cuisinier', 'Cuisinier', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(15, 'specialite', 20, 'pâtissier', 'pâtissier cuisinier', 'cuisinier', 'Pâtissier', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(16, 'specialite', 21, 'préparation repas', 'préparation repas cuisinier', 'cuisinier', 'Préparation repas', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(17, 'specialite', 19, 'traiteur', 'traiteur cuisinier', 'cuisinier', 'Traiteur', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(18, 'specialite', 28, 'dépannage', 'dépannage entretien', 'entretien', 'Dépannage', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(19, 'specialite', 29, 'entretien', 'entretien entretien', 'entretien', 'Entretien', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(20, 'specialite', 30, 'maintenance générale', 'maintenance générale entretien', 'entretien', 'Maintenance générale', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(21, 'specialite', 27, 'maintenance pc', 'maintenance pc entretien', 'entretien', 'Maintenance PC', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(22, 'specialite', 5, 'dépannage pc', 'dépannage pc informatique', 'informatique', 'Dépannage PC', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(23, 'specialite', 6, 'développement', 'développement informatique', 'informatique', 'Développement', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(24, 'specialite', 15, 'installation', 'installation informatique', 'informatique', 'Installation', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(25, 'specialite', 17, 'réparation', 'réparation informatique', 'informatique', 'Réparation', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(26, 'specialite', 16, 'support', 'support informatique', 'informatique', 'Support', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(27, 'specialite', 25, 'course', 'course livraison', 'livraison', 'Course', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(28, 'specialite', 24, 'livreur colis', 'livreur colis livraison', 'livraison', 'Livreur colis', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(29, 'specialite', 23, 'livreur repas', 'livreur repas livraison', 'livraison', 'Livreur repas', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(30, 'specialite', 26, 'transport', 'transport livraison', 'livraison', 'Transport', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(31, 'specialite', 13, 'aide aux devoirs', 'aide aux devoirs nourrice', 'nourrice', 'Aide aux devoirs', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(32, 'specialite', 4, 'babysitting', 'babysitting nourrice', 'nourrice', 'Babysitting', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(33, 'specialite', 12, 'garde d\'enfants', 'garde d\'enfants nourrice', 'nourrice', 'Garde d\'enfants', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(34, 'specialite', 14, 'garde de bébé', 'garde de bébé nourrice', 'nourrice', 'Garde de bébé', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(35, 'specialite', 3, 'nounou', 'nounou nourrice', 'nourrice', 'Nounou', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(36, 'specialite', 8, 'carreleur', 'carreleur travaux', 'travaux', 'Carreleur', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(37, 'specialite', 2, 'électricien', 'électricien travaux', 'travaux', 'Électricien', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(38, 'specialite', 10, 'maçon', 'maçon travaux', 'travaux', 'Maçon', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(39, 'specialite', 9, 'menuisier', 'menuisier travaux', 'travaux', 'Menuisier', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(40, 'specialite', 7, 'peintre', 'peintre travaux', 'travaux', 'Peintre', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(41, 'specialite', 1, 'plombier', 'plombier travaux', 'travaux', 'Plombier', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(42, 'specialite', 11, 'serrurier', 'serrurier travaux', 'travaux', 'Serrurier', NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(64, 'service', 1, 'travaux', 'travaux travaux et rénovation', 'travaux', NULL, NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(65, 'service', 2, 'nourrice', 'nourrice garde d\'enfants', 'nourrice', NULL, NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(66, 'service', 3, 'informatique', 'informatique informatique', 'informatique', NULL, NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(67, 'service', 4, 'cuisinier', 'cuisinier 👨‍🍳 cuisine et traiteur', 'cuisinier', NULL, NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(68, 'service', 5, 'livraison', 'livraison 🚚 livraison et courses', 'livraison', NULL, NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(69, 'service', 6, 'entretien', 'entretien nettoyage, jardinage et décoration à domicile', 'entretien', NULL, NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(70, 'service', 7, 'cours', 'cours 📚 cours et soutien scolaire', 'cours', NULL, NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(71, 'service', 8, 'beaute', 'beaute 💅 beauté et soins', 'beaute', NULL, NULL, NULL, NULL, 1, '2026-05-04 01:46:11'),
(79, 'annonce', 1, 'course livraison djelfa', 'course livraison djelfa mliliha 2222.00 Débutant', 'livraison', 'Course', 'Djelfa', 2222.00, 'offre', 1, '2026-05-04 01:46:12'),
(80, 'annonce', 2, 'chimie cours bordj bou arréridj', 'chimie cours bordj bou arréridj bordj el menseur 89999.00 Expert', 'cours', 'Chimie', 'Bordj Bou Arréridj', 89999.00, 'demande', 1, '2026-05-04 01:46:12'),
(81, 'annonce', 4, 'épilation beaute djelfa', 'épilation beaute djelfa el khemis 23000.00 Intermédiaire', 'beaute', 'Épilation', 'Djelfa', 23000.00, 'demande', 1, '2026-05-04 01:46:12'),
(82, 'annonce', 5, 'course livraison béchar', 'course livraison béchar abadla 1000.00 Expert', 'livraison', 'Course', 'Béchar', 1000.00, 'offre', 1, '2026-05-04 01:46:12'),
(83, 'annonce', 6, 'support informatique bordj bou arréridj', 'support informatique bordj bou arréridj beni amar 777.00 Intermédiaire', 'informatique', 'Support', 'Bordj Bou Arréridj', 777.00, 'demande', 1, '2026-05-04 01:46:12'),
(84, 'annonce', 7, 'installation informatique djelfa', 'installation informatique djelfa mliliha 6666.00 Intermédiaire', 'informatique', 'Installation', 'Djelfa', 6666.00, 'demande', 1, '2026-05-04 07:46:43');

-- --------------------------------------------------------

--
-- Structure de la table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `icone` varchar(10) DEFAULT NULL,
  `est_actif` tinyint(4) DEFAULT 1,
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `services`
--

INSERT INTO `services` (`id`, `nom`, `description`, `icone`, `est_actif`, `date_creation`) VALUES
(1, 'travaux', 'Travaux et rénovation', '🔧', 1, '2026-05-04 08:17:47'),
(2, 'nourrice', 'Garde d\'enfants', '👶', 1, '2026-05-04 08:17:47'),
(3, 'informatique', 'Informatique', '💻', 1, '2026-05-04 08:17:47'),
(4, 'cuisinier', 'Cuisine et traiteur', '👨‍🍳', 1, '2026-05-04 08:17:47'),
(5, 'livraison', 'Livraison et courses', '🚚', 1, '2026-05-04 08:17:47'),
(6, 'maintenance', 'Maintenance et entretien', '🔨', 1, '2026-05-04 08:17:47'),
(7, 'cours', 'Cours et soutien scolaire', '📚', 1, '2026-05-04 08:17:47'),
(8, 'beaute', 'Beauté et soins', '💅', 1, '2026-05-04 08:17:47');

-- --------------------------------------------------------

--
-- Structure de la table `specialites`
--

CREATE TABLE `specialites` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `est_actif` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `specialites`
--

INSERT INTO `specialites` (`id`, `service_id`, `nom`, `description`, `est_actif`) VALUES
(1, 1, 'Plombier', NULL, 1),
(2, 1, 'Électricien', NULL, 1),
(3, 1, 'Peintre', NULL, 1),
(4, 1, 'Menuisier', NULL, 1),
(5, 1, 'Carreleur', NULL, 1),
(6, 1, 'Maçon', NULL, 1),
(7, 2, 'Nounou', NULL, 1),
(8, 2, 'Babysitting', NULL, 1),
(9, 2, 'Garde enfant', NULL, 1),
(10, 3, 'Dépannage PC', NULL, 1),
(11, 3, 'Développement', NULL, 1),
(12, 3, 'Installation réseau', NULL, 1),
(13, 4, 'Cuisinier', NULL, 1),
(14, 4, 'Traiteur', NULL, 1),
(15, 4, 'Pâtissier', NULL, 1),
(16, 5, 'Livreur repas', NULL, 1),
(17, 5, 'Livreur colis', NULL, 1),
(18, 5, 'Course', NULL, 1),
(19, 6, 'Jardinier', NULL, 1),
(20, 6, 'Ménage', NULL, 1),
(21, 6, 'Entretien', NULL, 1),
(22, 7, 'Soutien scolaire', NULL, 1),
(23, 7, 'Cours maths', NULL, 1),
(24, 7, 'Cours français', NULL, 1),
(25, 7, 'Cours anglais', NULL, 1),
(26, 8, 'Coiffeur', NULL, 1),
(27, 8, 'Coiffeuse', NULL, 1),
(28, 8, 'Maquillage', NULL, 1),
(29, 8, 'Manucure', NULL, 1),
(30, 1, 'Charpentier', NULL, 1),
(31, 1, 'Plâtrier', NULL, 1),
(32, 1, 'Serrurier', NULL, 1),
(33, 1, 'Vitrier', NULL, 1),
(34, 2, 'Garde de bébé', NULL, 1),
(35, 2, 'Aide aux devoirs', NULL, 1),
(36, 2, 'Nounou à domicile', NULL, 1),
(37, 2, 'Garde partagée', NULL, 1),
(38, 2, 'Sortie d\'école', NULL, 1),
(39, 2, 'Garde de nuit', NULL, 1),
(40, 2, 'Baby-sitter senior', NULL, 1),
(41, 3, 'Réparation smartphone', NULL, 1),
(42, 3, 'Création de sites web', NULL, 1),
(43, 3, 'Sécurité informatique', NULL, 1),
(44, 3, 'Sauvegarde de données', NULL, 1),
(45, 3, 'Assistance à distance', NULL, 1),
(46, 3, 'Configuration réseau', NULL, 1),
(47, 3, 'Installation logiciel', NULL, 1),
(48, 4, 'Cuisine diététique', NULL, 1),
(49, 4, 'Cuisine du monde', NULL, 1),
(50, 4, 'Gâteau de mariage', NULL, 1),
(51, 4, 'Cocktail dinatoire', NULL, 1),
(52, 4, 'Cuisine végétarienne', NULL, 1),
(53, 4, 'Plats pour bébés', NULL, 1),
(54, 4, 'Cuisine festive', NULL, 1),
(55, 5, 'Livraison de médicaments', NULL, 1),
(56, 5, 'Livraison urgente', NULL, 1),
(57, 5, 'Courses supermarché', NULL, 1),
(58, 5, 'Transport de meubles', NULL, 1),
(59, 5, 'Livraison de fleurs', NULL, 1),
(60, 5, 'Livraison de colis légers', NULL, 1),
(61, 5, 'Livraison à vélo', NULL, 1),
(62, 6, 'Nettoyage vitres', NULL, 1),
(63, 6, 'Débouchage canalisations', NULL, 1),
(64, 6, 'Petits travaux de bricolage', NULL, 1),
(65, 6, 'Montage de meubles', NULL, 1),
(66, 6, 'Entretien piscine', NULL, 1),
(67, 6, 'Désinfection', NULL, 1),
(68, 6, 'Nettoyage après chantier', NULL, 1),
(69, 7, 'Cours scientifiques (SVT, PC)', NULL, 1),
(70, 7, 'Cours de langue (espagnol, allemand)', NULL, 1),
(71, 7, 'Préparation examens (BAC, concours)', NULL, 1),
(72, 7, 'Cours de codage (Python, Scratch)', NULL, 1),
(73, 7, 'Aide aux devoirs (primaire)', NULL, 1),
(74, 7, 'Cours de soutien universitaire', NULL, 1),
(75, 8, 'Soins du visage', NULL, 1),
(76, 8, 'Massage relaxant', NULL, 1),
(77, 8, 'Pose de vernis permanent', NULL, 1),
(78, 8, 'Soins des pieds (podologie)', NULL, 1),
(79, 8, 'Maquillage semi-permanent', NULL, 1),
(80, 8, 'Conseil en image', NULL, 1),
(81, 7, 'Maths (primaire)', NULL, 1),
(82, 7, 'Anglais (primaire)', NULL, 1),
(83, 7, 'Français (primaire)', NULL, 1),
(84, 7, 'Arabe (primaire)', NULL, 1),
(85, 7, 'Islamique (primaire)', NULL, 1),
(86, 7, 'Histoire (primaire)', NULL, 1),
(87, 7, 'Géographie (primaire)', NULL, 1),
(88, 7, 'Technologie (primaire)', NULL, 1),
(89, 7, 'Maths (CEM)', NULL, 1),
(90, 7, 'Anglais (CEM)', NULL, 1),
(91, 7, 'Français (CEM)', NULL, 1),
(92, 7, 'Arabe (CEM)', NULL, 1),
(93, 7, 'Islamique (CEM)', NULL, 1),
(94, 7, 'Histoire (CEM)', NULL, 1),
(95, 7, 'Géographie (CEM)', NULL, 1),
(96, 7, 'Physique (CEM)', NULL, 1),
(97, 7, 'Sciences (CEM)', NULL, 1),
(98, 7, 'Maths (lycée)', NULL, 1),
(99, 7, 'Anglais (lycée)', NULL, 1),
(100, 7, 'Français (lycée)', NULL, 1),
(101, 7, 'Arabe (lycée)', NULL, 1),
(102, 7, 'Islamique (lycée)', NULL, 1),
(103, 7, 'Histoire (lycée)', NULL, 1),
(104, 7, 'Géographie (lycée)', NULL, 1),
(105, 7, 'Physique (lycée)', NULL, 1),
(106, 7, 'Sciences (lycée)', NULL, 1),
(107, 7, 'Génie civil', NULL, 1),
(108, 7, 'Mécanique', NULL, 1),
(109, 7, 'Électricité', NULL, 1),
(110, 7, 'Chimie', NULL, 1),
(111, 7, 'Philosophie', NULL, 1),
(112, 7, 'Allemand', NULL, 1),
(113, 7, 'Espagnol', NULL, 1),
(114, 7, 'Droit', NULL, 1),
(115, 7, 'Comptabilité', NULL, 1),
(116, 7, 'Gestion', NULL, 1),
(192, 7, 'Maths', NULL, 1),
(193, 7, 'Anglais', NULL, 1),
(194, 7, 'Français', NULL, 1),
(195, 7, 'Arabe', NULL, 1),
(196, 7, 'Islamique', NULL, 1),
(197, 7, 'Histoire', NULL, 1),
(198, 7, 'Géographie', NULL, 1),
(199, 7, 'Technologie', NULL, 1),
(200, 7, 'Physique', NULL, 1),
(201, 7, 'Sciences', NULL, 1);

-- --------------------------------------------------------

--
-- Structure de la table `temoignages_site`
--

CREATE TABLE `temoignages_site` (
  `id` int(11) NOT NULL,
  `utilisateur_id` int(11) NOT NULL,
  `note` tinyint(1) NOT NULL CHECK (`note` between 1 and 5),
  `contenu` text NOT NULL,
  `prestataire_nom` varchar(100) DEFAULT NULL COMMENT 'Nom du prestataire évalué (optionnel)',
  `est_approuve` tinyint(1) DEFAULT 1 COMMENT '1 = visible, 0 = masqué par admin',
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `temoignages_site`
--

INSERT INTO `temoignages_site` (`id`, `utilisateur_id`, `note`, `contenu`, `prestataire_nom`, `est_approuve`, `date_creation`) VALUES
(1, 45, 5, 'ters bon travail je suis satisfaite', 'ahmad', 1, '2026-05-12 08:53:16'),
(2, 47, 5, 'je suis satisfaite merc', 'krim', 1, '2026-05-12 21:05:00'),
(3, 47, 5, 'hffhuweufoiasfofofofouuhfoiufewuihihfewfeuhfeuihfeiou', 'krim', 1, '2026-05-13 00:07:17'),
(4, 52, 5, 'tres bon travail je suis vraiment satisfaite merci', 'nada', 1, '2026-05-13 00:15:17');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `type` enum('particulier','prestataire') DEFAULT 'particulier',
  `role` enum('client','admin') DEFAULT 'client',
  `avatar` varchar(255) DEFAULT NULL,
  `est_actif` tinyint(4) DEFAULT 1,
  `date_inscription` datetime DEFAULT current_timestamp(),
  `derniere_connexion` datetime DEFAULT NULL,
  `wilaya` varchar(60) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `telephone`, `type`, `role`, `avatar`, `est_actif`, `date_inscription`, `derniere_connexion`, `wilaya`) VALUES
(1, 'Utilisateur Test', '', 'test@domiserv.dz', 'test_hash', '0000000000', 'prestataire', 'client', NULL, 1, '2026-05-09 20:42:38', NULL, NULL),
(36, 'Krim Noorhen', '', 'orhen@gmail.com', '$2y$10$liyJxTif7qTuyXJi4/7Boumfp.sAEfb6uCE/t.6qSNzevVTvKuDwi', '0799934133', 'particulier', 'client', NULL, 1, '2026-05-06 08:20:13', NULL, NULL),
(37, 'chadi', '', 'asid@gmail.com', '$2y$10$b6alCA8cLEnxVuhCDNCGle4PRuIDE4IAsO.r5iLaBRJjs8gjEJJdm', '0737412233', 'particulier', 'client', NULL, 1, '2026-05-06 08:24:35', NULL, NULL),
(38, 'chadi', '', 'tsid@gmail.com', '$2y$10$BkJ45BXYgG8EjjGtFHsy9eU0fE8ui6pNnT8S6TAbnr/LCKCyzg0yu', '0737412233', 'particulier', 'client', NULL, 1, '2026-05-06 08:28:14', NULL, NULL),
(39, 'chad', '', 'psid@gmail.com', '$2y$10$9oqyf5Bvx2NDsFmM8kKBR.qa/seotV.tVpQ3tEZmGv7A7OUpwmKpm', '9737412233', 'particulier', 'client', NULL, 1, '2026-05-06 08:34:30', NULL, NULL),
(40, 'chad', '', 'radin@gmail.com', '$2y$10$mI4xGVOj2lk0o1HfcHDlrufQAR0FBAFwz49S7ceqq2uCVk8uhHTvm', '9737412233', 'particulier', 'client', NULL, 1, '2026-05-06 08:34:53', NULL, NULL),
(41, 'chado', '', 'adin@gmail.com', '$2y$10$isLBPaY6aU7.lUk8orT1r.VqZ8JLyB4kGHlT6ID45s9XkXVlEyopq', '9737412233', 'particulier', 'client', NULL, 1, '2026-05-06 08:36:11', NULL, NULL),
(42, 'chadoh', '', 'adip@gmail.com', '$2y$10$1TMqw9XQxRFvoAZL6xWlZOXVf.aQ/MGLZLfqHoDaNCdakc8ps3SH.', '9737412233', 'particulier', 'client', NULL, 1, '2026-05-06 08:37:19', NULL, NULL),
(43, 'chadoh', '', 'dip@gmail.com', '$2y$10$1rkHdxTbUlHVWpsBQXy5R.1re2dImMIguUNGGI2/nFerW8xbUpLuq', '9737412233', 'particulier', 'client', NULL, 1, '2026-05-07 08:45:49', NULL, NULL),
(44, 'molip', '', 'joiu@gmail.com', '$2y$10$E84B7dyKzpkSr7v72hZ4JOCcDqaqQOJ2juFftZGT1MxlNZJHiQhie', '8787878787', 'particulier', 'client', NULL, 1, '2026-05-07 08:47:37', NULL, NULL),
(45, 'chadoh', '', 'dope@gmail.com', '$2y$10$tUK51xSa0ggEDF5mgWibruPwC5O8dMvptfyEB8NX5/0aWA/eUKaEu', '9737412233', 'particulier', 'client', NULL, 1, '2026-05-07 09:13:35', '2026-05-17 00:57:53', NULL),
(46, 'molip', '', 'joiq@gmail.com', '$2y$10$.dWIf2XSpd75JMRF21I9POjSjJacn4JRspVKDA6WJuUZl75QO0GUe', '8787878787', 'particulier', 'client', NULL, 1, '2026-05-07 09:14:59', NULL, NULL),
(47, '1111111', '', '11111111@gmail.com', '$2y$10$bsLxnEgsRL.VkstmXbvNjus1UGCz7SqExp27vGQVWS7yMR4E0aCOS', '0798751199', 'particulier', 'client', NULL, 1, '2026-05-07 09:18:53', '2026-05-17 00:45:24', NULL),
(48, 'massss', '', 'krimnoorhen6@gmail.com', '$2y$10$g6poC5xPovCDa5OndiQKi.O6NN.ti5g.iz7cwKXJjd9hzaLM39l0.', '9737412233', 'prestataire', 'client', NULL, 1, '2026-05-07 09:39:10', NULL, NULL),
(49, 'krim', '', 'krimnoorhen1@gmail.com', '$2y$10$xGEEpnB.zRIWWrqHPcaan.0ESaRY7UFmc9vxRawF0ixqqCIGRoNu6', '9737412233', 'particulier', 'client', NULL, 1, '2026-05-07 12:12:58', NULL, NULL),
(50, 'noorhen', '', 'krim@gmail.com', '$2y$10$z6dGtSwTVzoqSeu4OMvdE.9NCwl2rAYrsGeHv3HUjIzqZ4Y0a61dq', '0897654321', 'particulier', 'client', NULL, 1, '2026-05-07 12:49:00', NULL, NULL),
(51, 'noorhen', '', 'irim@gmail.com', '$2y$10$gh9vJGoE5XzhPNgxd9PZYOE9eOOvowEZhle9gJhJgJ9YYriu9smAa', '0897654321', 'particulier', 'client', NULL, 1, '2026-05-09 05:32:12', NULL, NULL),
(52, 'nada', '', 'nadaxisraax@gmail.com', '$2y$10$Uiac9D2RaaufSc3UCnWyv.UVZHFj8G3JC4VGbtpHyDGnbdmsCA8OC', '657203362', 'particulier', 'client', NULL, 1, '2026-05-13 00:13:39', '2026-05-13 00:26:30', NULL),
(53, 'noor', '', 'opilk@gmail.com', '$2y$10$sF9p5dy6EHiad4t0IwfIXe83aq1A9V1SBmgbsKHS1Ua91ok0FB4E.', '9737412233', 'particulier', 'client', NULL, 1, '2026-05-15 08:32:36', NULL, NULL),
(54, 'jamila', 'hayaet', 'krimnoorhen6@yahoo.fr', '$2y$10$hfvTYa5B9s5YYZlK5VJN8edLBZ6tAti7Ql6B7APdInBJKBZRuq3xu', '0798751144', 'particulier', 'client', NULL, 1, '2026-05-15 23:17:38', NULL, NULL),
(55, 'jamilati', 'hayaeti', 'imnoorhen6@yahoo.fr', '$2y$10$Zwvnhqg6qVtbn5PaCGMABuIb/Cktek9FGTRVUzLdTrHmLaFKSs9/i', '0790751144', 'particulier', 'client', NULL, 1, '2026-05-15 23:26:02', NULL, NULL),
(56, 'hou', 'ki', 'rimnoorhen6@yahoo.fr', '$2y$10$DOQ.dQnYz0jkXhjddapdxuvCY6JpJ1.RqDugH8Uzs33YfvGTERy.C', '0709990091', 'particulier', 'client', NULL, 1, '2026-05-16 05:25:58', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `wilayas`
--

CREATE TABLE `wilayas` (
  `id` int(11) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `code_postal` varchar(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `wilayas`
--

INSERT INTO `wilayas` (`id`, `nom`, `code_postal`) VALUES
(1, 'Adrar', NULL),
(2, 'Chlef', NULL),
(3, 'Laghouat', NULL),
(4, 'Oum El Bouagui', NULL),
(5, 'Batna', NULL),
(6, 'Bejaia', NULL),
(7, 'Biskra', NULL),
(8, 'Bechar', NULL),
(9, 'Blida', NULL),
(10, 'Bouira', NULL),
(11, 'Tamanrasset', NULL),
(12, 'Tebessa', NULL),
(13, 'Tlemcen', NULL),
(14, 'Tiaret', NULL),
(15, 'Tizi Ouzou', NULL),
(16, 'Alger', NULL),
(17, 'Djelfa', NULL),
(18, 'Jijel', NULL),
(19, 'Setif', NULL),
(20, 'Saida', NULL),
(21, 'Skikda', NULL),
(22, 'Sidi Bel Abbes', NULL),
(23, 'Annaba', NULL),
(24, 'Guelma', NULL),
(25, 'Constantine', NULL),
(26, 'Medea', NULL),
(27, 'Mostaganem', NULL),
(28, 'Msila', NULL),
(29, 'Mascara', NULL),
(30, 'Ouargla', NULL),
(31, 'Oran', NULL),
(32, 'El Bayadh', NULL),
(33, 'Illizi', NULL),
(34, 'Bordj Bou Arreridj', NULL),
(35, 'Boumerdes', NULL),
(36, 'El Tarf', NULL),
(37, 'Tindouf', NULL),
(38, 'Tissemsilt', NULL),
(39, 'El Oued', NULL),
(40, 'Khenchela', NULL),
(41, 'Souk Ahras', NULL),
(42, 'Tipaza', NULL),
(43, 'Mila', NULL),
(44, 'Ain Defla', NULL),
(45, 'Naama', NULL),
(46, 'Ain Temouchent', NULL),
(47, 'Ghardaia', NULL),
(48, 'Relizane', NULL),
(49, 'Timimoun', NULL),
(50, 'Bordj Badji Mokhtar', NULL),
(51, 'Ouled Djellal', NULL),
(52, 'Béni Abbès', NULL),
(53, 'In Salah', NULL),
(54, 'In Guezzam', NULL),
(55, 'Touggourt', NULL),
(56, 'Djanet', NULL),
(57, 'El M\'Ghair', NULL),
(58, 'El Meniaa', NULL);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `annonces`
--
ALTER TABLE `annonces`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`),
  ADD KEY `specialite_id` (`specialite_id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_active` (`est_active`),
  ADD KEY `idx_wilaya` (`wilaya`),
  ADD KEY `idx_date` (`date_creation`),
  ADD KEY `idx_recherche` (`service_id`,`specialite_id`,`est_active`,`type`);

--
-- Index pour la table `candidatures`
--
ALTER TABLE `candidatures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_annonce` (`annonce_id`),
  ADD KEY `idx_candidat` (`candidat_id`);

--
-- Index pour la table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `commentaires_likes`
--
ALTER TABLE `commentaires_likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_like` (`commentaire_id`,`utilisateur_id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`);

--
-- Index pour la table `commentaires_reponses`
--
ALTER TABLE `commentaires_reponses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`),
  ADD KEY `idx_parent` (`commentaire_parent_id`);

--
-- Index pour la table `communes`
--
ALTER TABLE `communes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_commune_par_wilaya` (`wilaya_id`,`nom`);

--
-- Index pour la table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prestation_id` (`prestation_id`),
  ADD KEY `client_id` (`client_id`);

--
-- Index pour la table `disponibilites`
--
ALTER TABLE `disponibilites`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_annonce` (`annonce_id`),
  ADD KEY `idx_date` (`date_disponible`);

--
-- Index pour la table `evaluations`
--
ALTER TABLE `evaluations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_evaluation` (`annonce_id`,`utilisateur_id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`),
  ADD KEY `idx_annonce` (`annonce_id`),
  ADD KEY `idx_note` (`note`);

--
-- Index pour la table `evaluations_temp`
--
ALTER TABLE `evaluations_temp`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_evaluation` (`annonce_id`,`utilisateur_id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`),
  ADD KEY `idx_annonce` (`annonce_id`),
  ADD KEY `idx_note` (`note`);

--
-- Index pour la table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `annonce_id` (`annonce_id`),
  ADD KEY `idx_conversation` (`expediteur_id`,`destinataire_id`),
  ADD KEY `idx_non_lus` (`destinataire_id`,`est_lu`);

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_utilisateur` (`utilisateur_id`),
  ADD KEY `idx_non_lues` (`utilisateur_id`,`est_lue`);

--
-- Index pour la table `prestations`
--
ALTER TABLE `prestations`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `reponses_likes`
--
ALTER TABLE `reponses_likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_like` (`reponse_id`,`utilisateur_id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`);

--
-- Index pour la table `search_index`
--
ALTER TABLE `search_index`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_search` (`search_term`,`est_actif`),
  ADD KEY `idx_keywords` (`search_keywords`(100)),
  ADD KEY `idx_source` (`source_type`,`source_id`);
ALTER TABLE `search_index` ADD FULLTEXT KEY `ft_search` (`search_keywords`);

--
-- Index pour la table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom` (`nom`),
  ADD KEY `idx_nom` (`nom`);

--
-- Index pour la table `specialites`
--
ALTER TABLE `specialites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_specialite_par_service` (`service_id`,`nom`),
  ADD KEY `idx_nom` (`nom`),
  ADD KEY `idx_recherche` (`nom`,`est_actif`);

--
-- Index pour la table `temoignages_site`
--
ALTER TABLE `temoignages_site`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_temo_user` (`utilisateur_id`),
  ADD KEY `idx_temo_approuve` (`est_approuve`,`date_creation`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_type` (`type`);

--
-- Index pour la table `wilayas`
--
ALTER TABLE `wilayas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom` (`nom`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `annonces`
--
ALTER TABLE `annonces`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT pour la table `candidatures`
--
ALTER TABLE `candidatures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `commentaires_likes`
--
ALTER TABLE `commentaires_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `commentaires_reponses`
--
ALTER TABLE `commentaires_reponses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `communes`
--
ALTER TABLE `communes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=834;

--
-- AUTO_INCREMENT pour la table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `disponibilites`
--
ALTER TABLE `disponibilites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT pour la table `evaluations`
--
ALTER TABLE `evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `evaluations_temp`
--
ALTER TABLE `evaluations_temp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT pour la table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `prestations`
--
ALTER TABLE `prestations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `reponses_likes`
--
ALTER TABLE `reponses_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `search_index`
--
ALTER TABLE `search_index`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT pour la table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `specialites`
--
ALTER TABLE `specialites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=203;

--
-- AUTO_INCREMENT pour la table `temoignages_site`
--
ALTER TABLE `temoignages_site`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT pour la table `wilayas`
--
ALTER TABLE `wilayas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `annonces`
--
ALTER TABLE `annonces`
  ADD CONSTRAINT `annonces_ibfk_1` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `annonces_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `annonces_ibfk_3` FOREIGN KEY (`specialite_id`) REFERENCES `specialites` (`id`);

--
-- Contraintes pour la table `candidatures`
--
ALTER TABLE `candidatures`
  ADD CONSTRAINT `candidatures_ibfk_1` FOREIGN KEY (`annonce_id`) REFERENCES `annonces` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `candidatures_ibfk_2` FOREIGN KEY (`candidat_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `commentaires_likes`
--
ALTER TABLE `commentaires_likes`
  ADD CONSTRAINT `commentaires_likes_ibfk_1` FOREIGN KEY (`commentaire_id`) REFERENCES `evaluations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commentaires_likes_ibfk_2` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `commentaires_reponses`
--
ALTER TABLE `commentaires_reponses`
  ADD CONSTRAINT `commentaires_reponses_ibfk_1` FOREIGN KEY (`commentaire_parent_id`) REFERENCES `evaluations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commentaires_reponses_ibfk_2` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `communes`
--
ALTER TABLE `communes`
  ADD CONSTRAINT `communes_ibfk_1` FOREIGN KEY (`wilaya_id`) REFERENCES `wilayas` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`prestation_id`) REFERENCES `prestations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `disponibilites`
--
ALTER TABLE `disponibilites`
  ADD CONSTRAINT `disponibilites_ibfk_1` FOREIGN KEY (`annonce_id`) REFERENCES `annonces` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `evaluations`
--
ALTER TABLE `evaluations`
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`annonce_id`) REFERENCES `annonces` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluations_ibfk_2` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`expediteur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`destinataire_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`annonce_id`) REFERENCES `annonces` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `reponses_likes`
--
ALTER TABLE `reponses_likes`
  ADD CONSTRAINT `reponses_likes_ibfk_1` FOREIGN KEY (`reponse_id`) REFERENCES `commentaires_reponses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reponses_likes_ibfk_2` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `specialites`
--
ALTER TABLE `specialites`
  ADD CONSTRAINT `specialites_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `temoignages_site`
--
ALTER TABLE `temoignages_site`
  ADD CONSTRAINT `fk_temo_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

DELIMITER $$
--
-- Évènements
--
CREATE DEFINER=`root`@`localhost` EVENT `update_search_index_event` ON SCHEDULE EVERY 1 HOUR STARTS '2026-05-04 01:46:09' ON COMPLETION NOT PRESERVE ENABLE DO CALL update_search_index()$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
