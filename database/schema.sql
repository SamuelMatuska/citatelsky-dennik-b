/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.20-11.8.10-MariaDB, for debian-linux-gnu (aarch64)
--
-- Host: localhost    Database: citatelsky
-- ------------------------------------------------------
-- Server version	11.8.10-MariaDB-ubu2404

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `kniha`
--

DROP TABLE IF EXISTS `kniha`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kniha` (
  `id_kniha` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_kniznica` int(10) unsigned NOT NULL,
  `id_zaner` tinyint(3) unsigned NOT NULL,
  `id_stav` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `nazov` varchar(255) NOT NULL,
  `autor` varchar(255) NOT NULL,
  `rok_vydania` smallint(6) NOT NULL,
  `pocet_stran` int(10) unsigned NOT NULL,
  `isbn` varchar(13) DEFAULT NULL,
  `precitane_strany` int(10) unsigned NOT NULL DEFAULT 0,
  `datum_dokoncenia` date DEFAULT NULL,
  `cielovy_datum` date DEFAULT NULL,
  `priorita` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id_kniha`),
  KEY `kniha_id_kniznica_index` (`id_kniznica`),
  KEY `kniha_id_zaner_index` (`id_zaner`),
  KEY `kniha_id_stav_index` (`id_stav`),
  CONSTRAINT `kniha_id_kniznica_foreign` FOREIGN KEY (`id_kniznica`) REFERENCES `kniznica` (`id_kniznica`) ON DELETE CASCADE,
  CONSTRAINT `kniha_id_stav_foreign` FOREIGN KEY (`id_stav`) REFERENCES `stav_knihy` (`id_stav`),
  CONSTRAINT `kniha_id_zaner_foreign` FOREIGN KEY (`id_zaner`) REFERENCES `zaner` (`id_zaner`),
  CONSTRAINT `chk_kniha_pocet_stran` CHECK (`pocet_stran` >= 1),
  CONSTRAINT `chk_kniha_precitane` CHECK (`precitane_strany` <= `pocet_stran`),
  CONSTRAINT `chk_kniha_priorita` CHECK (`priorita` is null or `priorita` >= 1)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kniznica`
--

DROP TABLE IF EXISTS `kniznica`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kniznica` (
  `id_kniznica` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_pouzivatel` int(10) unsigned NOT NULL,
  `nazov` varchar(100) NOT NULL,
  PRIMARY KEY (`id_kniznica`),
  UNIQUE KEY `kniznica_id_pouzivatel_nazov_unique` (`id_pouzivatel`,`nazov`),
  CONSTRAINT `kniznica_id_pouzivatel_foreign` FOREIGN KEY (`id_pouzivatel`) REFERENCES `pouzivatel` (`id_pouzivatel`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `polozka_zoznamu`
--

DROP TABLE IF EXISTS `polozka_zoznamu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `polozka_zoznamu` (
  `id_zoznam` int(10) unsigned NOT NULL,
  `id_kniha` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id_zoznam`,`id_kniha`),
  KEY `polozka_zoznamu_id_kniha_index` (`id_kniha`),
  CONSTRAINT `polozka_zoznamu_id_kniha_foreign` FOREIGN KEY (`id_kniha`) REFERENCES `kniha` (`id_kniha`) ON DELETE CASCADE,
  CONSTRAINT `polozka_zoznamu_id_zoznam_foreign` FOREIGN KEY (`id_zoznam`) REFERENCES `zoznam_odporucani` (`id_zoznam`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pouzivatel`
--

DROP TABLE IF EXISTS `pouzivatel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pouzivatel` (
  `id_pouzivatel` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(254) NOT NULL,
  `heslo_hash` varchar(255) NOT NULL,
  PRIMARY KEY (`id_pouzivatel`),
  UNIQUE KEY `pouzivatel_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `poznamka`
--

DROP TABLE IF EXISTS `poznamka`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `poznamka` (
  `id_poznamka` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_kniha` int(10) unsigned NOT NULL,
  `text` text NOT NULL,
  `vytvorena` datetime NOT NULL,
  PRIMARY KEY (`id_poznamka`),
  KEY `poznamka_id_kniha_index` (`id_kniha`),
  CONSTRAINT `poznamka_id_kniha_foreign` FOREIGN KEY (`id_kniha`) REFERENCES `kniha` (`id_kniha`) ON DELETE CASCADE,
  CONSTRAINT `chk_poznamka_text` CHECK (char_length(`text`) between 1 and 5000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pripomienka`
--

DROP TABLE IF EXISTS `pripomienka`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pripomienka` (
  `id_pripomienka` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_kniha` int(10) unsigned NOT NULL,
  `id_stav_pripomienky` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `cas_pripomienky` datetime NOT NULL,
  PRIMARY KEY (`id_pripomienka`),
  KEY `pripomienka_id_kniha_index` (`id_kniha`),
  KEY `pripomienka_id_stav_pripomienky_index` (`id_stav_pripomienky`),
  CONSTRAINT `pripomienka_id_kniha_foreign` FOREIGN KEY (`id_kniha`) REFERENCES `kniha` (`id_kniha`) ON DELETE CASCADE,
  CONSTRAINT `pripomienka_id_stav_pripomienky_foreign` FOREIGN KEY (`id_stav_pripomienky`) REFERENCES `stav_pripomienky` (`id_stav_pripomienky`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `stav_knihy`
--

DROP TABLE IF EXISTS `stav_knihy`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stav_knihy` (
  `id_stav` tinyint(3) unsigned NOT NULL,
  `nazov` varchar(50) NOT NULL,
  PRIMARY KEY (`id_stav`),
  UNIQUE KEY `stav_knihy_nazov_unique` (`nazov`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `stav_pripomienky`
--

DROP TABLE IF EXISTS `stav_pripomienky`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stav_pripomienky` (
  `id_stav_pripomienky` tinyint(3) unsigned NOT NULL,
  `nazov` varchar(50) NOT NULL,
  PRIMARY KEY (`id_stav_pripomienky`),
  UNIQUE KEY `stav_pripomienky_nazov_unique` (`nazov`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `zaner`
--

DROP TABLE IF EXISTS `zaner`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `zaner` (
  `id_zaner` tinyint(3) unsigned NOT NULL,
  `nazov` varchar(50) NOT NULL,
  PRIMARY KEY (`id_zaner`),
  UNIQUE KEY `zaner_nazov_unique` (`nazov`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `zdielanie`
--

DROP TABLE IF EXISTS `zdielanie`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `zdielanie` (
  `id_zoznam` int(10) unsigned NOT NULL,
  `id_pouzivatel` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id_zoznam`,`id_pouzivatel`),
  KEY `zdielanie_id_pouzivatel_index` (`id_pouzivatel`),
  CONSTRAINT `zdielanie_id_pouzivatel_foreign` FOREIGN KEY (`id_pouzivatel`) REFERENCES `pouzivatel` (`id_pouzivatel`) ON DELETE CASCADE,
  CONSTRAINT `zdielanie_id_zoznam_foreign` FOREIGN KEY (`id_zoznam`) REFERENCES `zoznam_odporucani` (`id_zoznam`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `zoznam_odporucani`
--

DROP TABLE IF EXISTS `zoznam_odporucani`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `zoznam_odporucani` (
  `id_zoznam` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_vlastnik` int(10) unsigned NOT NULL,
  `nazov` varchar(100) NOT NULL,
  PRIMARY KEY (`id_zoznam`),
  KEY `zoznam_odporucani_id_vlastnik_index` (`id_vlastnik`),
  CONSTRAINT `zoznam_odporucani_id_vlastnik_foreign` FOREIGN KEY (`id_vlastnik`) REFERENCES `pouzivatel` (`id_pouzivatel`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed
