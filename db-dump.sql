-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: admin_polls
-- ------------------------------------------------------
-- Server version	8.0.46-0ubuntu0.24.04.6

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
-- Table structure for table `answer_options`
--

DROP TABLE IF EXISTS `answer_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `answer_options` (
  `answer_id` bigint unsigned NOT NULL,
  `option_id` bigint unsigned NOT NULL,
  `option_text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`answer_id`,`option_id`),
  KEY `answer_options_option_id_foreign` (`option_id`),
  CONSTRAINT `answer_options_answer_id_foreign` FOREIGN KEY (`answer_id`) REFERENCES `answers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `answer_options_option_id_foreign` FOREIGN KEY (`option_id`) REFERENCES `options` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `answer_options`
--

LOCK TABLES `answer_options` WRITE;
/*!40000 ALTER TABLE `answer_options` DISABLE KEYS */;
/*!40000 ALTER TABLE `answer_options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `answers`
--

DROP TABLE IF EXISTS `answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `response_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `question_text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_answered` tinyint(1) NOT NULL,
  `scale_value` tinyint unsigned DEFAULT NULL,
  `text_value` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `answers_response_id_question_id_unique` (`response_id`,`question_id`),
  KEY `answers_question_id_scale_value_index` (`question_id`,`scale_value`),
  CONSTRAINT `answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `answers_response_id_foreign` FOREIGN KEY (`response_id`) REFERENCES `responses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `answers`
--

LOCK TABLES `answers` WRITE;
/*!40000 ALTER TABLE `answers` DISABLE KEYS */;
/*!40000 ALTER TABLE `answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `api_tokens`
--

DROP TABLE IF EXISTS `api_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_hash_unique` (`token_hash`),
  KEY `api_tokens_user_id_foreign` (`user_id`),
  CONSTRAINT `api_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `api_tokens`
--

LOCK TABLES `api_tokens` WRITE;
/*!40000 ALTER TABLE `api_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `api_tokens` ENABLE KEYS */;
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
  `actor` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `audit_logs_actor_created_at_index` (`actor`,`created_at`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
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
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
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
  `expiration` int NOT NULL,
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
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_title_unique` (`title`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Образование','2026-12-15 05:22:54','2026-12-15 05:22:54'),(2,'IT и технологии','2026-12-15 05:22:54','2026-12-15 05:22:54'),(3,'Студенческая жизнь','2026-12-15 05:22:54','2026-12-15 05:22:54'),(4,'Спорт и здоровье','2026-12-15 05:22:54','2026-12-15 05:22:54'),(5,'Питание','2026-12-15 05:22:54','2026-12-15 05:22:54'),(6,'Культура и досуг','2026-12-15 05:22:54','2026-12-15 05:22:54'),(7,'Карьера и трудоустройство','2026-12-15 05:22:54','2026-12-15 05:22:54');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'2026_01_01_000001_create_poll_tables',1),(4,'2026_01_01_000002_create_link_and_response_tables',1),(5,'2026_01_01_000003_create_audit_and_token_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `options`
--

DROP TABLE IF EXISTS `options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `text` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_ci NOT NULL,
  `position` tinyint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `options_question_id_text_unique` (`question_id`,`text`),
  CONSTRAINT `options_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `options`
--

LOCK TABLES `options` WRITE;
/*!40000 ALTER TABLE `options` DISABLE KEYS */;
INSERT INTO `options` VALUES (1,2,'Слишком простые',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(2,2,'Оптимальные',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(3,2,'Сложные, но выполнимые',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(4,2,'Слишком сложные',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(5,3,'Маршрутизация и контроллеры',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(6,3,'Eloquent ORM',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(7,3,'Миграции и сидеры',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(8,3,'Валидация и Form Request',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(9,3,'Аутентификация и авторизация',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(10,3,'Тестирование',6,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(11,4,'Меньше 2 часов',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(12,4,'2–4 часа',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(13,4,'5–8 часов',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(14,4,'Больше 8 часов',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(15,6,'PHP',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(16,6,'Python',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(17,6,'JavaScript / TypeScript',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(18,6,'C# / .NET',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(19,6,'Java / Kotlin',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(20,6,'C / C++',6,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(21,7,'VS Code',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(22,7,'PhpStorm',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(23,7,'Visual Studio',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(24,7,'IntelliJ IDEA',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(25,7,'Vim / Neovim',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(26,7,'Sublime Text',6,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(27,8,'Да, постоянно',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(28,8,'Иногда',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(29,8,'Пробовал(а), но отказался(-ась)',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(30,8,'Нет, никогда',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(31,9,'Генерация кода',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(32,9,'Поиск ошибок',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(33,9,'Объяснение чужого кода',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(34,9,'Написание тестов',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(35,9,'Документация и комментарии',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(36,11,'MySQL / MariaDB',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(37,11,'PostgreSQL',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(38,11,'SQLite',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(39,11,'MS SQL Server',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(40,11,'MongoDB',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(41,12,'1',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(42,12,'2',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(43,12,'3',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(44,12,'4 и более',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(45,15,'Кухни',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(46,15,'Душевые',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(47,15,'Интернет',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(48,15,'Прачечная',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(49,15,'Учебные комнаты',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(50,15,'Охрана и пропускной режим',6,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(51,17,'Каждый день',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(52,17,'2–3 раза в неделю',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(53,17,'Раз в неделю',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(54,17,'Реже раза в неделю',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(55,17,'Не занимаюсь',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(56,18,'Футбол',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(57,18,'Волейбол',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(58,18,'Баскетбол',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(59,18,'Плавание',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(60,18,'Настольный теннис',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(61,18,'Киберспорт',6,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(62,19,'Меньше 5',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(63,19,'5–6',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(64,19,'7–8',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(65,19,'Больше 8',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(66,21,'Каждый учебный день',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(67,21,'Несколько раз в неделю',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(68,21,'Редко',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(69,21,'Никогда',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(70,24,'Вегетарианские блюда',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(71,24,'Бизнес-ланчи',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(72,24,'Выпечку и десерты',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(73,24,'Кофе «с собой»',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(74,24,'Полезные перекусы',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(75,26,'Хакатон',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(76,26,'Квиз',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(77,26,'Концерт «Студенческая весна»',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(78,26,'Кинопоказ',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(79,26,'Турнир по настольным играм',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(80,26,'Экскурсия на IT-предприятие',6,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(81,27,'Будни, после пар',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(82,27,'Суббота, днём',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(83,27,'Воскресенье, днём',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(84,28,'Да',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(85,28,'Нет',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(86,30,'Да, по специальности',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(87,30,'Да, не по специальности',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(88,30,'Нет, но ищу работу',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(89,30,'Нет и не ищу',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(90,31,'Backend-разработка',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(91,31,'Frontend-разработка',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(92,31,'Мобильная разработка',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(93,31,'Тестирование (QA)',4,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(94,31,'DevOps',5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(95,31,'Анализ данных',6,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(96,32,'До 300 000 ₸',1,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(97,32,'300 000 – 500 000 ₸',2,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(98,32,'500 000 – 800 000 ₸',3,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(99,32,'Больше 800 000 ₸',4,'2026-12-15 05:22:54','2026-12-15 05:22:54');
/*!40000 ALTER TABLE `options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `polls`
--

DROP TABLE IF EXISTS `polls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `polls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(2000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('draft','published','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `auto_publish` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `polls_category_id_foreign` (`category_id`),
  KEY `polls_deleted_at_created_at_index` (`deleted_at`,`created_at`),
  KEY `polls_status_ends_at_index` (`status`,`ends_at`),
  KEY `polls_title_index` (`title`),
  CONSTRAINT `polls_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `polls`
--

LOCK TABLES `polls` WRITE;
/*!40000 ALTER TABLE `polls` DISABLE KEYS */;
INSERT INTO `polls` VALUES (1,1,'Оценка курса «Основы backend-разработки»','Помогите сделать курс лучше: оцените лекции, практические занятия и нагрузку. Опрос анонимный и займёт около 3 минут.','published',NULL,NULL,0,'2026-12-15 05:22:54','2026-12-15 05:22:54',NULL),(2,2,'Языки программирования и инструменты студентов','Опрос о том, какими языками и инструментами разработки пользуются студенты IT-специальностей.','published','2026-09-01 00:00:00',NULL,0,'2026-12-15 05:22:54','2026-12-15 05:22:54',NULL),(3,3,'Условия проживания в общежитии','Опрос для студентов, проживающих в общежитии. Результаты будут переданы в студенческий совет.','published','2026-11-01 06:00:00','2027-01-31 18:00:00',0,'2026-12-15 05:22:54','2026-12-15 05:22:54',NULL),(4,4,'Физическая активность студентов','Узнаем, как часто студенты занимаются спортом и какие секции стоит открыть в университете.','published',NULL,NULL,0,'2026-12-15 05:22:54','2026-12-15 05:22:54',NULL),(5,5,'Качество питания в столовой','Оцените работу университетской столовой и буфетов. Опрос завершён, результаты переданы администрации.','closed','2026-03-01 05:00:00','2026-06-30 18:00:00',0,'2026-12-15 05:22:54','2026-12-15 05:22:54',NULL),(6,6,'Мероприятия на весенний семестр','Выберите мероприятия, которые студенческий совет проведёт весной. Опрос начнётся после зимней сессии.','published','2027-02-01 04:00:00','2027-02-28 18:00:00',0,'2026-12-15 05:22:54','2026-12-15 05:22:54',NULL),(7,7,'Планы после выпуска','Опрос для студентов старших курсов о планах на трудоустройство. Опрос ещё готовится и не опубликован.','draft',NULL,NULL,0,'2026-12-15 05:22:54','2026-12-15 05:22:54',NULL);
/*!40000 ALTER TABLE `polls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questions`
--

DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `type` enum('single','multiple','scale','text') COLLATE utf8mb4_unicode_ci NOT NULL,
  `text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `position` int unsigned NOT NULL,
  `min_choices` tinyint unsigned DEFAULT NULL,
  `max_choices` tinyint unsigned DEFAULT NULL,
  `scale_max` tinyint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questions_poll_id_position_index` (`poll_id`,`position`),
  CONSTRAINT `questions_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questions`
--

LOCK TABLES `questions` WRITE;
/*!40000 ALTER TABLE `questions` DISABLE KEYS */;
INSERT INTO `questions` VALUES (1,1,'scale','Насколько в целом вы довольны курсом?',1,1,NULL,NULL,10,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(2,1,'single','Как вы оцениваете сложность практических заданий?',1,2,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(3,1,'multiple','Какие темы курса оказались для вас наиболее полезными?',1,3,1,3,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(4,1,'single','Сколько часов в неделю вы тратите на самостоятельную работу по курсу?',1,4,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(5,1,'text','Что бы вы изменили в курсе?',0,5,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(6,2,'single','Какой язык программирования вы считаете для себя основным?',1,1,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(7,2,'multiple','Какими редакторами кода и IDE вы пользуетесь?',1,2,1,4,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(8,2,'single','Пользуетесь ли вы ИИ-ассистентами при написании кода?',1,3,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(9,2,'multiple','Для каких задач вы применяете ИИ-ассистентов?',0,4,1,5,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(10,2,'scale','Насколько уверенно вы работаете с Git?',1,5,NULL,NULL,5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(11,2,'single','Какую СУБД вы используете чаще всего?',1,6,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(12,3,'single','Сколько человек проживает в вашей комнате?',1,1,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(13,3,'scale','Оцените чистоту мест общего пользования',1,2,NULL,NULL,5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(14,3,'scale','Оцените качество Wi-Fi в общежитии',1,3,NULL,NULL,5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(15,3,'multiple','Что нужно улучшить в первую очередь?',1,4,1,2,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(16,3,'text','Опишите проблему, с которой вы столкнулись (если есть)',0,5,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(17,4,'single','Как часто вы занимаетесь спортом?',1,1,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(18,4,'multiple','Какие секции вы хотели бы посещать?',1,2,1,3,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(19,4,'single','Сколько часов вы обычно спите в будние дни?',1,3,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(20,4,'scale','Оцените своё самочувствие во время сессии',0,4,NULL,NULL,10,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(21,5,'single','Как часто вы обедаете в столовой университета?',1,1,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(22,5,'scale','Оцените вкус блюд',1,2,NULL,NULL,5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(23,5,'scale','Оцените соотношение цены и качества',1,3,NULL,NULL,5,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(24,5,'multiple','Что бы вы хотели видеть в меню?',0,4,1,4,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(25,5,'text','Ваши пожелания столовой',0,5,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(26,6,'multiple','Какие мероприятия вы готовы посетить?',1,1,2,4,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(27,6,'single','Какое время проведения вам удобнее?',1,2,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(28,6,'single','Готовы ли вы помочь в организации?',1,3,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(29,6,'text','Предложите своё мероприятие',0,4,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(30,7,'single','Работаете ли вы сейчас?',1,1,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(31,7,'multiple','Какие направления вам интересны?',1,2,1,3,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(32,7,'single','Какую зарплату вы ожидаете на первой работе?',1,3,NULL,NULL,NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54'),(33,7,'scale','Насколько вы готовы к техническому собеседованию?',1,4,NULL,NULL,10,'2026-12-15 05:22:54','2026-12-15 05:22:54');
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `responses`
--

DROP TABLE IF EXISTS `responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `responses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `short_link_id` bigint unsigned NOT NULL,
  `form_token` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `submitted_at` datetime NOT NULL,
  `duration_seconds` int unsigned NOT NULL,
  `is_suspicious` tinyint(1) NOT NULL DEFAULT '0',
  `is_excluded` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `responses_form_token_unique` (`form_token`),
  KEY `responses_short_link_id_foreign` (`short_link_id`),
  KEY `responses_poll_id_submitted_at_index` (`poll_id`,`submitted_at`),
  KEY `responses_stats_index` (`poll_id`,`is_excluded`,`short_link_id`,`submitted_at`),
  CONSTRAINT `responses_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `responses_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `responses`
--

LOCK TABLES `responses` WRITE;
/*!40000 ALTER TABLE `responses` DISABLE KEYS */;
/*!40000 ALTER TABLE `responses` ENABLE KEYS */;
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
  KEY `sessions_last_activity_index` (`last_activity`),
  CONSTRAINT `sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `short_links`
--

DROP TABLE IF EXISTS `short_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `short_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `code` char(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `title` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_completions` int unsigned DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `visits_count` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `short_links_code_unique` (`code`),
  KEY `short_links_poll_id_foreign` (`poll_id`),
  CONSTRAINT `short_links_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `short_links`
--

LOCK TABLES `short_links` WRITE;
/*!40000 ALTER TABLE `short_links` DISABLE KEYS */;
/*!40000 ALTER TABLE `short_links` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `login` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','analyst') COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_login_unique` (`login`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$12$zoO5kEaJqoXHlM35E3BhhecBCJxLdYLQlEYuJmZJOdg6x.5VVK9vq','admin',NULL,'2026-12-15 05:22:53','2026-12-15 05:22:53'),(2,'analyst','$2y$12$iVebw.Q8hl0GAZlMWXSu9OWY8rpu4haNUX/aC0eIrInOjulKxBBI.','analyst',NULL,'2026-12-15 05:22:54','2026-12-15 05:22:54');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
