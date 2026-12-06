-- MySQL dump 10.13  Distrib 8.0.45, for Win64 (x86_64)
--
-- Host: MySQL-8.0    Database: ecocity
-- ------------------------------------------------------
-- Server version	8.0.45

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `activity_directions`
--

DROP TABLE IF EXISTS `activity_directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_directions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `icon` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `activity_directions_slug_unique` (`slug`),
  UNIQUE KEY `activity_directions_title_unique` (`title`),
  KEY `activity_directions_sort_order_index` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_directions`
--

LOCK TABLES `activity_directions` WRITE;
/*!40000 ALTER TABLE `activity_directions` DISABLE KEYS */;
INSERT INTO `activity_directions` VALUES (1,'parks','Уборка парков и скверов','Очищаем зелёные зоны от мусора, листвы и сухих веток, благоустраиваем аллеи и места отдыха.','tree',1,'2026-12-05 11:05:14','2026-12-05 11:05:14'),(2,'rivers','Очистка берегов водоёмов','Собираем пластик и бытовой мусор на берегах рек и озёр, передаём вторсырьё на переработку.','water',2,'2026-12-05 11:05:14','2026-12-05 11:05:14'),(3,'streets','Уборка городских улиц','Приводим в порядок дворы, улицы, тротуары, остановки и общественные пространства.','broom',3,'2026-12-05 11:05:14','2026-12-05 11:05:14'),(4,'greening','Озеленение территорий','Высаживаем саженцы деревьев, кустарники и цветы, ухаживаем за городскими посадками.','sprout',4,'2026-12-05 11:05:14','2026-12-05 11:05:14');
/*!40000 ALTER TABLE `activity_directions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditable_type` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditable_id` bigint unsigned NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  KEY `audit_logs_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,'event.status_changed','App\\Models\\Event',6,'{\"status\": \"registration_open\"}','{\"reason\": \"Неблагоприятный прогноз погоды: штормовое предупреждение\", \"status\": \"cancelled\"}','127.0.0.1','EcoCitySeeder/1.0','2026-12-03 02:00:00');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('ecocity-cache-ecocity.site_stats','a:4:{s:10:\"volunteers\";i:29;s:5:\"teams\";i:6;s:16:\"completed_events\";i:1;s:19:\"attended_volunteers\";i:10;}',1796547861);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registration_members`
--

DROP TABLE IF EXISTS `event_registration_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registration_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attended` tinyint(1) DEFAULT NULL,
  `marked_by` bigint unsigned DEFAULT NULL,
  `marked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reg_members_reg_user_unique` (`event_registration_id`,`user_id`),
  KEY `event_registration_members_marked_by_foreign` (`marked_by`),
  KEY `event_registration_members_user_id_attended_index` (`user_id`,`attended`),
  CONSTRAINT `event_registration_members_event_registration_id_foreign` FOREIGN KEY (`event_registration_id`) REFERENCES `event_registrations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `event_registration_members_marked_by_foreign` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_registration_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registration_members`
--

LOCK TABLES `event_registration_members` WRITE;
/*!40000 ALTER TABLE `event_registration_members` DISABLE KEYS */;
INSERT INTO `event_registration_members` VALUES (1,1,3,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(2,1,4,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(3,1,5,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(4,1,6,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(5,1,7,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(6,2,8,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(7,2,9,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(8,2,10,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(9,2,11,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(10,2,12,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(11,2,13,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(12,2,14,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(13,3,15,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(14,3,16,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(15,3,17,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(16,3,18,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(17,3,19,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(18,3,20,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(19,3,21,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(20,3,22,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(21,4,15,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(22,4,16,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(23,4,17,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(24,4,18,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(25,4,19,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(26,4,20,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(27,4,21,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(28,4,22,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(29,5,3,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(30,5,4,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(31,5,5,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(32,5,6,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(33,5,7,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(34,6,23,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(35,6,24,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(36,6,25,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(37,7,26,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(38,7,27,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(39,8,3,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(40,8,4,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(41,8,5,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(42,8,6,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(43,9,15,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(44,9,16,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(45,9,17,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(46,9,18,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(47,9,19,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(48,9,20,1,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(49,9,21,0,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(50,9,22,0,1,'2026-11-15 04:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15'),(51,10,8,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(52,10,9,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(53,10,10,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(54,10,11,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(55,10,12,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(56,10,13,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(57,10,14,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15');
/*!40000 ALTER TABLE `event_registration_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registrations`
--

DROP TABLE IF EXISTS `event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `registered_by` bigint unsigned NOT NULL,
  `status` enum('confirmed','waitlisted','cancelled_by_team','excluded_by_admin','cancelled_by_event','waitlist_expired') COLLATE utf8mb4_unicode_ci NOT NULL,
  `participants_count` int unsigned NOT NULL,
  `waitlist_position` int unsigned DEFAULT NULL,
  `cancelled_by` bigint unsigned DEFAULT NULL,
  `cancel_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_event_team_key` varchar(64) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`status` in (_utf8mb4'confirmed',_utf8mb4'waitlisted')),concat(`event_id`,_utf8mb4':',`team_id`),NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_registrations_active_event_team_unique` (`active_event_team_key`),
  KEY `event_registrations_registered_by_foreign` (`registered_by`),
  KEY `event_registrations_cancelled_by_foreign` (`cancelled_by`),
  KEY `event_registrations_event_id_status_waitlist_position_index` (`event_id`,`status`,`waitlist_position`),
  KEY `event_registrations_team_id_status_index` (`team_id`,`status`),
  KEY `event_registrations_status_index` (`status`),
  CONSTRAINT `event_registrations_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`),
  CONSTRAINT `event_registrations_registered_by_foreign` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`),
  CONSTRAINT `event_registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`),
  CONSTRAINT `event_registrations_participants_count_check` CHECK ((`participants_count` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registrations`
--

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
INSERT INTO `event_registrations` (`id`, `event_id`, `team_id`, `registered_by`, `status`, `participants_count`, `waitlist_position`, `cancelled_by`, `cancel_reason`, `confirmed_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES (1,1,1,3,'confirmed',5,NULL,NULL,NULL,'2026-12-01 01:00:00',NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(2,1,2,8,'confirmed',7,NULL,NULL,NULL,'2026-12-02 04:00:00',NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(3,2,3,15,'confirmed',8,NULL,NULL,NULL,'2026-12-01 05:00:00',NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(4,3,3,15,'confirmed',8,NULL,NULL,NULL,'2026-12-03 00:00:00',NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(5,3,1,3,'waitlisted',5,1,NULL,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(6,4,4,23,'confirmed',3,NULL,NULL,NULL,'2026-11-27 02:00:00',NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(7,4,5,26,'confirmed',2,NULL,NULL,NULL,'2026-11-28 05:00:00',NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(8,5,1,3,'confirmed',4,NULL,NULL,NULL,'2026-11-07 01:00:00',NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(9,5,3,15,'confirmed',8,NULL,NULL,NULL,'2026-11-08 02:00:00',NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(10,6,2,8,'cancelled_by_event',7,NULL,1,'Неблагоприятный прогноз погоды: штормовое предупреждение','2026-11-29 00:00:00','2026-12-03 02:00:00','2026-12-05 11:05:15','2026-12-05 11:05:15');
/*!40000 ALTER TABLE `event_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_status_histories`
--

DROP TABLE IF EXISTS `event_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `from_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `event_status_histories_changed_by_foreign` (`changed_by`),
  KEY `event_status_histories_event_id_created_at_index` (`event_id`,`created_at`),
  CONSTRAINT `event_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_status_histories_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_status_histories`
--

LOCK TABLES `event_status_histories` WRITE;
/*!40000 ALTER TABLE `event_status_histories` DISABLE KEYS */;
INSERT INTO `event_status_histories` VALUES (1,4,1,NULL,'draft','Создание мероприятия','2026-11-23 00:00:00'),(2,4,1,'draft','registration_open','Открытие регистрации','2026-11-24 23:00:00'),(3,4,1,'registration_open','registration_closed','Плановое закрытие регистрации','2026-12-04 08:00:00'),(4,5,1,NULL,'draft','Создание мероприятия','2026-10-29 00:00:00'),(5,5,1,'draft','registration_open','Открытие регистрации','2026-10-30 23:00:00'),(6,5,1,'registration_open','registration_closed','Закрытие регистрации перед мероприятием','2026-11-13 08:00:00'),(7,5,1,'registration_closed','completed','Мероприятие успешно проведено и завершено','2026-11-15 04:00:00'),(8,6,1,NULL,'draft','Создание мероприятия','2026-11-23 00:00:00'),(9,6,1,'draft','registration_open','Открытие регистрации','2026-11-24 23:00:00'),(10,6,1,'registration_open','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-03 02:00:00');
/*!40000 ALTER TABLE `event_status_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `direction_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_participants` int unsigned NOT NULL,
  `registration_starts_at` timestamp NOT NULL,
  `registration_ends_at` timestamp NOT NULL,
  `status` enum('draft','registration_open','registration_closed','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancel_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_created_by_foreign` (`created_by`),
  KEY `events_status_starts_at_index` (`status`,`starts_at`),
  KEY `events_direction_id_status_starts_at_index` (`direction_id`,`status`,`starts_at`),
  KEY `events_starts_at_index` (`starts_at`),
  KEY `events_ends_at_index` (`ends_at`),
  KEY `events_registration_ends_at_index` (`registration_ends_at`),
  KEY `events_status_index` (`status`),
  CONSTRAINT `events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `events_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `activity_directions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `events_dates_order_check` CHECK ((`ends_at` > `starts_at`)),
  CONSTRAINT `events_max_participants_check` CHECK ((`max_participants` > 0)),
  CONSTRAINT `events_reg_before_start_check` CHECK ((`registration_ends_at` <= `starts_at`)),
  CONSTRAINT `events_reg_dates_order_check` CHECK ((`registration_ends_at` >= `registration_starts_at`))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,1,1,'Субботник в Центральном парке','Уборка центральных аллей, газонов и зон отдыха в Центральном парке.\nСоберём бытовой мусор, сухую листву и ветки, подготовим территорию к летнему сезону.\nПерчатки, мешки и инвентарь выдаются организаторами перед стартом.','2026-12-12 00:00:00','2026-12-12 04:00:00','Центральный парк, Астана',20,'2026-11-29 23:00:00','2026-12-10 08:00:00','registration_open','assets/images/event-park.jpg',NULL,1,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(2,2,1,'Очистка берега реки Есиль','Очистим береговую линию реки Есиль от пластика и бытового мусора, который попадает в воду.\nСобранные отходы будут отсортированы по фракциям и переданы на переработку.','2026-12-12 03:00:00','2026-12-12 07:00:00','Набережная реки Есиль, Астана',15,'2026-11-29 23:00:00','2026-12-11 08:00:00','registration_open','assets/images/event-river.jpg',NULL,1,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(3,3,1,'Чистые улицы Старого города','Уборка тротуаров, скверов и общественных пространств в исторической части города.\nРаботаем в составе команд по закреплённым секторам с последующим вывозом собранного мусора.','2026-12-16 23:00:00','2026-12-17 02:00:00','Улица Кенесары, Старый город, Астана',10,'2026-12-01 23:00:00','2026-12-15 08:00:00','registration_open','assets/images/event-street.jpg',NULL,1,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(4,4,1,'Высадка деревьев в сквере Победы','Высаживаем саженцы лиственных и хвойных деревьев, оформляем лунки и выполняем первый полив.\nВесь посадочный материал и садовый инвентарь предоставляет команда EcoCity.','2026-12-07 00:00:00','2026-12-07 05:00:00','Сквер Победы, Астана',30,'2026-11-24 23:00:00','2026-12-04 08:00:00','registration_closed','assets/images/event-greening.jpg',NULL,1,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(5,2,1,'Весенняя уборка набережной','Весенняя экологическая акция по очистке набережной после таяния снега и мастер-класс по сортировке вторсырья.\nПо итогам мероприятия участникам начисляются волонтёрские часы.','2026-11-15 00:00:00','2026-11-15 03:00:00','Центральная набережная, Астана',25,'2026-10-30 23:00:00','2026-11-13 08:00:00','completed','assets/images/event-sorting.jpg',NULL,1,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(6,3,1,'Эко-марафон','Масштабный городской эко-марафон с раздельным сбором отходов по нескольким районам города.','2026-12-19 22:00:00','2026-12-20 02:00:00','Проспект Мангилик Ел, Астана',50,'2026-11-24 23:00:00','2026-12-15 08:00:00','cancelled','assets/images/about-team.jpg','Неблагоприятный прогноз погоды: штормовое предупреждение',1,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(7,4,1,'Озеленение школьного двора','Совместная акция со школьниками и волонтёрами по высадке кустарников и разбивке клумб на пришкольной территории.','2027-01-04 00:00:00','2027-01-04 03:00:00','Школа-лицей № 54, Астана',20,'2026-12-09 23:00:00','2026-12-30 08:00:00','draft','assets/images/event-greening.jpg',NULL,1,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(8,1,1,'Уборка лесопарка','Очистка лесопарковой зоны от бытового мусора и валежника.\nРегистрация команд откроется за 23 дня до начала акции.','2026-12-30 00:00:00','2026-12-30 04:00:00','Зелёный пояс Астаны, участок № 3',40,'2026-12-06 23:00:00','2026-12-25 08:00:00','registration_open','assets/images/event-park.jpg',NULL,1,'2026-12-05 11:05:15','2026-12-05 11:05:15');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000010_create_activity_directions_table',1),(5,'2026_01_01_000020_create_teams_table',1),(6,'2026_01_01_000030_create_team_members_table',1),(7,'2026_01_01_000040_create_team_requests_and_invitations_tables',1),(8,'2026_01_01_000050_create_events_tables',1),(9,'2026_01_01_000060_create_event_registrations_tables',1),(10,'2026_01_01_000070_create_volunteer_applications_table',1),(11,'2026_01_01_000080_create_notifications_and_audit_logs_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_notifiable_read_idx` (`notifiable_id`,`notifiable_type`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('71c8a4c6-fdc4-4866-863a-1c77b5bee7f2','App\\Notifications\\SystemEventNotification','App\\Models\\User',3,'{\"title\":\"Новая заявка на вступление в команду\",\"message\":\"Пользователь Алмас Токтаров подал заявку на вступление в команду «Зелёный патруль».\",\"url\":\"\\/teams\\/1\"}',NULL,'2026-12-04 05:00:00','2026-12-04 05:00:00'),('a7d64d03-6b57-4d30-8323-57009f3dc26c','App\\Notifications\\SystemEventNotification','App\\Models\\User',3,'{\"title\":\"Команда добавлена в лист ожидания\",\"message\":\"Команда «Зелёный патруль» поставлена в лист ожидания (позиция 1) на мероприятие «Чистые улицы Старого города».\",\"url\":\"\\/events\\/3\"}',NULL,'2026-12-03 00:05:00','2026-12-03 00:05:00'),('d6259fdc-9ced-4948-9b88-c67e092b5cb5','App\\Notifications\\SystemEventNotification','App\\Models\\User',3,'{\"title\":\"Регистрация команды подтверждена\",\"message\":\"Команда «Зелёный патруль» успешно зарегистрирована на мероприятие «Субботник в Центральном парке».\",\"url\":\"\\/events\\/1\"}','2026-12-02 02:00:00','2026-12-01 01:05:00','2026-12-02 02:00:00');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('ETpcVWNiVJKYXLLjmarc34NqbsRqKll50wcLF4Fl',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiIyTFJzMnk4bmhRMzE5RWVORmwxVmdpNUVGdjE5WkFDWFRLVmo3cERyIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwIiwicm91dGUiOiJob21lIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1796547261),('VQgWigIsGjGuGSteXNPSj9eC74BbwE9oJ17ohuUv',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJuRUFsYXJ4cGlPVE1zR2t5NmM5TVZLN0lCVHJINkNrWFlodGg5RDl5IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwIiwicm91dGUiOiJob21lIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1796491430);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_invitations`
--

DROP TABLE IF EXISTS `team_invitations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_invitations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `max_uses` int unsigned NOT NULL,
  `uses_count` int unsigned NOT NULL DEFAULT '0',
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_invitations_token_hash_unique` (`token_hash`),
  KEY `team_invitations_created_by_foreign` (`created_by`),
  KEY `team_invitations_team_id_revoked_at_expires_at_index` (`team_id`,`revoked_at`,`expires_at`),
  KEY `team_invitations_expires_at_index` (`expires_at`),
  KEY `team_invitations_revoked_at_index` (`revoked_at`),
  CONSTRAINT `team_invitations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `team_invitations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `team_invitations_max_uses_check` CHECK ((`max_uses` > 0)),
  CONSTRAINT `team_invitations_uses_count_check` CHECK ((`uses_count` <= `max_uses`))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_invitations`
--

LOCK TABLES `team_invitations` WRITE;
/*!40000 ALTER TABLE `team_invitations` DISABLE KEYS */;
INSERT INTO `team_invitations` VALUES (1,2,8,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049','2026-12-08 08:00:00',5,0,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(2,2,8,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04','2026-12-03 08:00:00',5,0,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15');
/*!40000 ALTER TABLE `team_invitations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_join_requests`
--

DROP TABLE IF EXISTS `team_join_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_join_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `message` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected','withdrawn','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reject_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `team_join_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `team_join_requests_team_id_status_index` (`team_id`,`status`),
  KEY `team_join_requests_user_id_status_index` (`user_id`,`status`),
  KEY `team_join_requests_status_index` (`status`),
  CONSTRAINT `team_join_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `team_join_requests_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `team_join_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_join_requests`
--

LOCK TABLES `team_join_requests` WRITE;
/*!40000 ALTER TABLE `team_join_requests` DISABLE KEYS */;
INSERT INTO `team_join_requests` VALUES (1,4,29,'После расформирования прошлой команды ищу новый коллектив.','pending',NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(2,1,30,'Хочу участвовать в уборках парков вместе с вашей командой!','pending',NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(3,3,30,'Готов помогать на крупных городских субботниках.','pending',NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(4,2,31,'Хочу присоединиться к вашей команде.','rejected',8,'2026-12-05 09:05:14','Набор в команду временно приостановлен.','2026-12-05 04:05:14','2026-12-05 09:05:14');
/*!40000 ALTER TABLE `team_join_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_members`
--

DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_captain` tinyint(1) NOT NULL DEFAULT '0',
  `joined_at` timestamp NOT NULL,
  `left_at` timestamp NULL DEFAULT NULL,
  `leave_reason` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active_user_id` bigint unsigned GENERATED ALWAYS AS (if((`left_at` is null),`user_id`,NULL)) STORED,
  `active_captain_team_id` bigint unsigned GENERATED ALWAYS AS (if(((`left_at` is null) and (`is_captain` = 1)),`team_id`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_members_active_user_unique` (`active_user_id`),
  UNIQUE KEY `team_members_active_captain_team_unique` (`active_captain_team_id`),
  KEY `team_members_team_id_left_at_index` (`team_id`,`left_at`),
  KEY `team_members_user_id_left_at_index` (`user_id`,`left_at`),
  KEY `team_members_left_at_index` (`left_at`),
  CONSTRAINT `team_members_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`),
  CONSTRAINT `team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_members`
--

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` (`id`, `team_id`, `user_id`, `is_captain`, `joined_at`, `left_at`, `leave_reason`, `created_at`, `updated_at`) VALUES (1,1,3,1,'2026-10-26 00:00:00',NULL,NULL,'2026-10-26 00:00:00','2026-10-26 00:00:00'),(2,1,4,0,'2026-10-26 00:15:00',NULL,NULL,'2026-10-26 00:15:00','2026-10-26 00:15:00'),(3,1,5,0,'2026-10-26 00:30:00',NULL,NULL,'2026-10-26 00:30:00','2026-10-26 00:30:00'),(4,1,6,0,'2026-10-26 01:00:00',NULL,NULL,'2026-10-26 01:00:00','2026-10-26 01:00:00'),(5,1,7,0,'2026-11-25 02:00:00',NULL,NULL,'2026-11-25 02:00:00','2026-11-25 02:00:00'),(6,2,8,1,'2026-10-20 23:00:00',NULL,NULL,'2026-10-20 23:00:00','2026-10-20 23:00:00'),(7,2,9,0,'2026-10-22 01:00:00',NULL,NULL,'2026-10-22 01:00:00','2026-10-22 01:00:00'),(8,2,10,0,'2026-10-22 02:00:00',NULL,NULL,'2026-10-22 02:00:00','2026-10-22 02:00:00'),(9,2,11,0,'2026-10-23 04:00:00',NULL,NULL,'2026-10-23 04:00:00','2026-10-23 04:00:00'),(10,2,12,0,'2026-10-24 05:00:00',NULL,NULL,'2026-10-24 05:00:00','2026-10-24 05:00:00'),(11,2,13,0,'2026-10-25 06:00:00',NULL,NULL,'2026-10-25 06:00:00','2026-10-25 06:00:00'),(12,2,14,0,'2026-10-26 07:00:00',NULL,NULL,'2026-10-26 07:00:00','2026-10-26 07:00:00'),(13,3,15,1,'2026-10-15 23:00:00',NULL,NULL,'2026-10-15 23:00:00','2026-10-15 23:00:00'),(14,3,16,0,'2026-10-17 00:00:00',NULL,NULL,'2026-10-17 00:00:00','2026-10-17 00:00:00'),(15,3,17,0,'2026-10-17 01:00:00',NULL,NULL,'2026-10-17 01:00:00','2026-10-17 01:00:00'),(16,3,18,0,'2026-10-18 02:00:00',NULL,NULL,'2026-10-18 02:00:00','2026-10-18 02:00:00'),(17,3,19,0,'2026-10-19 03:00:00',NULL,NULL,'2026-10-19 03:00:00','2026-10-19 03:00:00'),(18,3,20,0,'2026-10-20 04:00:00',NULL,NULL,'2026-10-20 04:00:00','2026-10-20 04:00:00'),(19,3,21,0,'2026-10-21 05:00:00',NULL,NULL,'2026-10-21 05:00:00','2026-10-21 05:00:00'),(20,3,22,0,'2026-10-22 06:00:00',NULL,NULL,'2026-10-22 06:00:00','2026-10-22 06:00:00'),(21,4,23,1,'2026-10-31 00:00:00',NULL,NULL,'2026-10-31 00:00:00','2026-10-31 00:00:00'),(22,4,24,0,'2026-11-01 01:00:00',NULL,NULL,'2026-11-01 01:00:00','2026-11-01 01:00:00'),(23,4,25,0,'2026-11-02 02:00:00',NULL,NULL,'2026-11-02 02:00:00','2026-11-02 02:00:00'),(24,5,26,1,'2026-11-05 00:00:00',NULL,NULL,'2026-11-05 00:00:00','2026-11-05 00:00:00'),(25,5,27,0,'2026-11-06 01:00:00',NULL,NULL,'2026-11-06 01:00:00','2026-11-06 01:00:00'),(26,6,28,1,'2026-11-30 00:00:00',NULL,NULL,'2026-11-30 00:00:00','2026-11-30 00:00:00'),(27,7,29,0,'2026-09-16 00:00:00','2026-11-05 08:00:00','Команда расформирована','2026-09-16 00:00:00','2026-11-05 08:00:00');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teams`
--

DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `normalized_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `captain_id` bigint unsigned DEFAULT NULL,
  `disbanded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_normalized_name` varchar(50) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`disbanded_at` is null),lower(`normalized_name`),NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_active_normalized_name_unique` (`active_normalized_name`),
  KEY `teams_captain_id_foreign` (`captain_id`),
  KEY `teams_disbanded_at_index` (`disbanded_at`),
  CONSTRAINT `teams_captain_id_foreign` FOREIGN KEY (`captain_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `name`, `normalized_name`, `description`, `captain_id`, `disbanded_at`, `created_at`, `updated_at`) VALUES (1,'Зелёный патруль','зелёный патруль','Активная команда волонтёров Астаны. Регулярно участвуем в уборке парков и набережной реки Есиль.',3,NULL,'2026-10-26 00:00:00','2026-10-26 00:00:00'),(2,'Чистый берег','чистый берег','Специализируемся на очистке берегов рек и водоёмов от пластика и бытовых отходов.',8,NULL,'2026-10-20 23:00:00','2026-10-20 23:00:00'),(3,'Эко-десант','эко-десант','Большая дружная команда студентов и молодых специалистов для масштабных субботников.',15,NULL,'2026-10-15 23:00:00','2026-10-15 23:00:00'),(4,'Листопад','листопад','Команда по благоустройству скверов, парковых аллей и озеленению жилых кварталов.',23,NULL,'2026-10-31 00:00:00','2026-10-31 00:00:00'),(5,'Городские садовники','городские садовники','Высаживаем деревья и кустарники, заботимся о зелёном фонде города.',26,NULL,'2026-11-05 00:00:00','2026-11-05 00:00:00'),(6,'Одиночка','одиночка','Новая команда в процессе набора участников.',28,NULL,'2026-11-30 00:00:00','2026-11-30 00:00:00'),(7,'Старая гвардия','старая гвардия','Историческая команда первого сезона экологических акций.',29,'2026-11-05 08:00:00','2026-09-16 00:00:00','2026-11-05 08:00:00');
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blocked_at` timestamp NULL DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_role_index` (`role`),
  KEY `users_is_blocked_index` (`is_blocked`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор EcoCity','admin@ecocity.wsk','+77000000001','admin',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$3sqQz3pag1SV09qfrCrQ5eZNmCQJEAxTwSXnVj8AQotVJv.9JNqbu',NULL,'2026-09-05 23:00:00','2026-12-05 11:05:14'),(2,'Второй администратор','admin2@ecocity.wsk','+77000000002','admin',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$r23XkGgWvigwEiymuA76DuT.tjBo1QWpztBjVfNMMmre2JH7P7Rk.',NULL,'2026-09-10 23:00:00','2026-12-05 11:05:14'),(3,'Айгерим Садыкова','user01@ecocity.wsk','+77011000001','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-07 00:00:00','2026-12-05 11:05:14'),(4,'Данияр Нурланов','user02@ecocity.wsk','+77011000002','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-08 00:00:00','2026-12-05 11:05:14'),(5,'Мадина Касымова','user03@ecocity.wsk','+77011000003','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-09 00:00:00','2026-12-05 11:05:14'),(6,'Арман Сулейменов','user04@ecocity.wsk','+77011000004','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-10 00:00:00','2026-12-05 11:05:14'),(7,'Алина Бекова','user05@ecocity.wsk','+77011000005','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-11 00:00:00','2026-12-05 11:05:14'),(8,'Тимур Жумабаев','user06@ecocity.wsk','+77011000006','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-12 00:00:00','2026-12-05 11:05:14'),(9,'Динара Алимова','user07@ecocity.wsk','+77011000007','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-13 00:00:00','2026-12-05 11:05:14'),(10,'Руслан Омаров','user08@ecocity.wsk','+77011000008','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-14 00:00:00','2026-12-05 11:05:14'),(11,'Жанар Искакова','user09@ecocity.wsk','+77011000009','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-15 00:00:00','2026-12-05 11:05:14'),(12,'Ерлан Сериков','user10@ecocity.wsk','+77011000010','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-16 00:00:00','2026-12-05 11:05:14'),(13,'Камила Тажибаева','user11@ecocity.wsk','+77011000011','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-17 00:00:00','2026-12-05 11:05:14'),(14,'Санжар Ахметов','user12@ecocity.wsk','+77011000012','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-18 00:00:00','2026-12-05 11:05:14'),(15,'Асель Кенжебаева','user13@ecocity.wsk','+77011000013','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-19 00:00:00','2026-12-05 11:05:14'),(16,'Нурсултан Болатов','user14@ecocity.wsk','+77011000014','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-20 00:00:00','2026-12-05 11:05:14'),(17,'Аружан Маратова','user15@ecocity.wsk','+77011000015','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-21 00:00:00','2026-12-05 11:05:14'),(18,'Бауыржан Тулегенов','user16@ecocity.wsk','+77011000016','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-22 00:00:00','2026-12-05 11:05:14'),(19,'Сауле Досмагамбетова','user17@ecocity.wsk','+77011000017','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-23 00:00:00','2026-12-05 11:05:14'),(20,'Ильяс Калиев','user18@ecocity.wsk','+77011000018','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-24 00:00:00','2026-12-05 11:05:14'),(21,'Гульмира Рахимова','user19@ecocity.wsk','+77011000019','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-25 00:00:00','2026-12-05 11:05:14'),(22,'Азамат Есенов','user20@ecocity.wsk','+77011000020','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-26 00:00:00','2026-12-05 11:05:14'),(23,'Зарина Мухамедова','user21@ecocity.wsk','+77011000021','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-27 00:00:00','2026-12-05 11:05:14'),(24,'Олжас Смагулов','user22@ecocity.wsk','+77011000022','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-28 00:00:00','2026-12-05 11:05:14'),(25,'Амина Даулетова','user23@ecocity.wsk','+77011000023','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-29 00:00:00','2026-12-05 11:05:14'),(26,'Кайрат Нургалиев','user24@ecocity.wsk','+77011000024','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-30 00:00:00','2026-12-05 11:05:14'),(27,'Лейла Абишева','user25@ecocity.wsk','+77011000025','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-10-31 00:00:00','2026-12-05 11:05:14'),(28,'Максат Жаксылыков','user26@ecocity.wsk','+77011000026','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-11-01 00:00:00','2026-12-05 11:05:14'),(29,'Сабина Ибраева','user27@ecocity.wsk','+77011000027','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-11-02 00:00:00','2026-12-05 11:05:14'),(30,'Алмас Токтаров','user28@ecocity.wsk','+77011000028','user',0,NULL,NULL,0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-11-03 00:00:00','2026-12-05 11:05:14'),(31,'Айдана Кожахметова','user29@ecocity.wsk','+77011000029','user',0,NULL,NULL,1,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-11-04 00:00:00','2026-12-05 11:05:14'),(32,'Бекзат Мусин','user30@ecocity.wsk','+77011000030','user',1,'Нарушение правил сообщества','2026-11-30 04:00:00',0,'2026-12-05 11:05:14','$2y$12$1RnC33dKosRKdSohEFKiZeiodqGNkWbCw79Odkyaz6ORUduUKXihy',NULL,'2026-11-05 00:00:00','2026-12-05 11:05:14');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_applications`
--

DROP TABLE IF EXISTS `volunteer_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `participation_format` enum('individual','team') COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `preferred_time` enum('weekdays_morning','weekdays_evening','weekends_morning','weekends_afternoon') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `personal_data_agreed` tinyint(1) NOT NULL DEFAULT '1',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reject_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `volunteer_applications_direction_id_foreign` (`direction_id`),
  KEY `volunteer_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `volunteer_applications_created_user_id_foreign` (`created_user_id`),
  KEY `volunteer_applications_status_created_at_index` (`status`,`created_at`),
  KEY `volunteer_applications_email_index` (`email`),
  KEY `volunteer_applications_phone_index` (`phone`),
  KEY `volunteer_applications_status_index` (`status`),
  CONSTRAINT `volunteer_applications_created_user_id_foreign` FOREIGN KEY (`created_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `activity_directions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_applications`
--

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` VALUES (1,'Алия Нурмагамбетова','aliya.volunteer@example.kz','+77051112233','individual',NULL,1,'weekends_morning',1,'pending',NULL,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(2,'Рустем Каримов','rustem.team@example.kz','+77052223344','team','Листопад',3,'weekends_afternoon',1,'pending',NULL,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(3,'Дина Серикбаева','dina.newfaces@example.kz','+77053334455','team','Новые лица',4,'weekdays_evening',1,'pending',NULL,NULL,NULL,NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(4,'Айдана Кожахметова','user29@ecocity.wsk','+77011000029','individual',NULL,2,'weekends_morning',1,'approved',1,'2026-12-02 04:00:00',NULL,31,'2026-12-05 11:05:15','2026-12-05 11:05:15'),(5,'Тестовый Заявитель','rejected.applicant@example.kz','+77059998877','individual',NULL,1,'weekdays_morning',1,'rejected',1,'2026-12-01 06:00:00','Указаны некорректные контактные данные для связи.',NULL,'2026-12-05 11:05:15','2026-12-05 11:05:15');
/*!40000 ALTER TABLE `volunteer_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'ecocity'
--

--
-- Dumping routines for database 'ecocity'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-06 22:32:54
