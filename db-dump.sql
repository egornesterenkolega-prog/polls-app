-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: polls
-- ------------------------------------------------------
-- Server version	8.4.3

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
-- Table structure for table `api_tokens`
--

DROP TABLE IF EXISTS `api_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_hash_unique` (`token_hash`),
  KEY `api_tokens_user_id_foreign` (`user_id`),
  CONSTRAINT `api_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `api_tokens`
--

LOCK TABLES `api_tokens` WRITE;
/*!40000 ALTER TABLE `api_tokens` DISABLE KEYS */;
INSERT INTO `api_tokens` VALUES (1,1,'Demo (Postman)','c2ed58f1e8f096d700c7d7a38401e9bb68ec651c8ef79c18ecd87fb9bc907c47',NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23');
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
  `user_login` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_created_at_index` (`created_at`),
  KEY `audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `audit_logs_user_id_index` (`user_id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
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
  PRIMARY KEY (`key`)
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
  PRIMARY KEY (`key`)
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
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_title_key_unique` (`title_key`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Образование','образование','2026-12-04 03:48:22','2026-12-04 03:48:22'),(2,'IT и технологии','it и технологии','2026-12-04 03:48:22','2026-12-04 03:48:22'),(3,'Студенческая жизнь','студенческая жизнь','2026-12-04 03:48:22','2026-12-04 03:48:22'),(4,'Спорт и здоровье','спорт и здоровье','2026-12-04 03:48:22','2026-12-04 03:48:22'),(5,'Питание','питание','2026-12-04 03:48:22','2026-12-04 03:48:22'),(6,'Культура и досуг','культура и досуг','2026-12-04 03:48:22','2026-12-04 03:48:22'),(7,'Карьера и трудоустройство','карьера и трудоустройство','2026-12-04 03:48:22','2026-12-04 03:48:22');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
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
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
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
-- Table structure for table `form_issues`
--

DROP TABLE IF EXISTS `form_issues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `form_issues` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `short_link_id` bigint unsigned NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issued_at` timestamp NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `option_order` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `form_issues_token_unique` (`token`),
  KEY `form_issues_short_link_id_foreign` (`short_link_id`),
  CONSTRAINT `form_issues_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `form_issues`
--

LOCK TABLES `form_issues` WRITE;
/*!40000 ALTER TABLE `form_issues` DISABLE KEYS */;
/*!40000 ALTER TABLE `form_issues` ENABLE KEYS */;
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
  `attempts` tinyint unsigned NOT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_01_000001_create_categories_table',1),(5,'2026_12_01_000002_create_polls_tables',1),(6,'2026_12_01_000003_create_short_links_table',1),(7,'2026_12_01_000004_create_responses_tables',1),(8,'2026_12_01_000005_create_audit_and_tokens_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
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
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `shuffle_options` tinyint(1) NOT NULL DEFAULT '0',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `polls_category_id_status_index` (`category_id`,`status`),
  KEY `polls_status_index` (`status`),
  KEY `polls_created_at_index` (`created_at`),
  KEY `polls_deleted_at_index` (`deleted_at`),
  CONSTRAINT `polls_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `polls`
--

LOCK TABLES `polls` WRITE;
/*!40000 ALTER TABLE `polls` DISABLE KEYS */;
INSERT INTO `polls` VALUES (1,1,'Оценка курса «Основы backend-разработки»','Помогите сделать курс лучше: оцените лекции, практические занятия и нагрузку. Опрос анонимный и займёт около 3 минут.','published',NULL,NULL,0,NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(2,2,'Языки программирования и инструменты студентов','Опрос о том, какими языками и инструментами разработки пользуются студенты IT-специальностей.','published','2026-08-31 19:00:00',NULL,0,NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(3,3,'Условия проживания в общежитии','Опрос для студентов, проживающих в общежитии. Результаты будут переданы в студенческий совет.','published','2026-11-01 01:00:00','2027-01-31 13:00:00',0,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(4,4,'Физическая активность студентов','Узнаем, как часто студенты занимаются спортом и какие секции стоит открыть в университете.','published',NULL,NULL,0,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(5,5,'Качество питания в столовой','Оцените работу университетской столовой и буфетов. Опрос завершён, результаты переданы администрации.','closed','2026-03-01 00:00:00','2026-06-30 13:00:00',0,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(6,6,'Мероприятия на весенний семестр','Выберите мероприятия, которые студенческий совет проведёт весной. Опрос начнётся после зимней сессии.','published','2027-01-31 23:00:00','2027-02-28 13:00:00',0,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(7,7,'Планы после выпуска','Опрос для студентов старших курсов о планах на трудоустройство. Опрос ещё готовится и не опубликован.','draft',NULL,NULL,0,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23');
/*!40000 ALTER TABLE `polls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `question_options`
--

DROP TABLE IF EXISTS `question_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `question_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` smallint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `question_options_question_id_position_index` (`question_id`,`position`),
  CONSTRAINT `question_options_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `question_options`
--

LOCK TABLES `question_options` WRITE;
/*!40000 ALTER TABLE `question_options` DISABLE KEYS */;
INSERT INTO `question_options` VALUES (1,2,'Слишком простые',1,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(2,2,'Оптимальные',2,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(3,2,'Сложные, но выполнимые',3,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(4,2,'Слишком сложные',4,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(5,3,'Маршрутизация и контроллеры',1,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(6,3,'Eloquent ORM',2,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(7,3,'Миграции и сидеры',3,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(8,3,'Валидация и Form Request',4,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(9,3,'Аутентификация и авторизация',5,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(10,3,'Тестирование',6,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(11,4,'Меньше 2 часов',1,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(12,4,'2–4 часа',2,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(13,4,'5–8 часов',3,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(14,4,'Больше 8 часов',4,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(15,6,'PHP',1,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(16,6,'Python',2,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(17,6,'JavaScript / TypeScript',3,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(18,6,'C# / .NET',4,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(19,6,'Java / Kotlin',5,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(20,6,'C / C++',6,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(21,7,'VS Code',1,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(22,7,'PhpStorm',2,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(23,7,'Visual Studio',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(24,7,'IntelliJ IDEA',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(25,7,'Vim / Neovim',5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(26,7,'Sublime Text',6,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(27,8,'Да, постоянно',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(28,8,'Иногда',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(29,8,'Пробовал(а), но отказался(-ась)',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(30,8,'Нет, никогда',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(31,9,'Генерация кода',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(32,9,'Поиск ошибок',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(33,9,'Объяснение чужого кода',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(34,9,'Написание тестов',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(35,9,'Документация и комментарии',5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(36,11,'MySQL / MariaDB',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(37,11,'PostgreSQL',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(38,11,'SQLite',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(39,11,'MS SQL Server',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(40,11,'MongoDB',5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(41,12,'1',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(42,12,'2',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(43,12,'3',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(44,12,'4 и более',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(45,15,'Кухни',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(46,15,'Душевые',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(47,15,'Интернет',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(48,15,'Прачечная',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(49,15,'Учебные комнаты',5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(50,15,'Охрана и пропускной режим',6,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(51,17,'Каждый день',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(52,17,'2–3 раза в неделю',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(53,17,'Раз в неделю',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(54,17,'Реже раза в неделю',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(55,17,'Не занимаюсь',5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(56,18,'Футбол',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(57,18,'Волейбол',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(58,18,'Баскетбол',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(59,18,'Плавание',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(60,18,'Настольный теннис',5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(61,18,'Киберспорт',6,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(62,19,'Меньше 5',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(63,19,'5–6',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(64,19,'7–8',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(65,19,'Больше 8',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(66,21,'Каждый учебный день',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(67,21,'Несколько раз в неделю',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(68,21,'Редко',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(69,21,'Никогда',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(70,24,'Вегетарианские блюда',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(71,24,'Бизнес-ланчи',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(72,24,'Выпечку и десерты',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(73,24,'Кофе «с собой»',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(74,24,'Полезные перекусы',5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(75,26,'Хакатон',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(76,26,'Квиз',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(77,26,'Концерт «Студенческая весна»',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(78,26,'Кинопоказ',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(79,26,'Турнир по настольным играм',5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(80,26,'Экскурсия на IT-предприятие',6,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(81,27,'Будни, после пар',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(82,27,'Суббота, днём',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(83,27,'Воскресенье, днём',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(84,28,'Да',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(85,28,'Нет',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(86,30,'Да, по специальности',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(87,30,'Да, не по специальности',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(88,30,'Нет, но ищу работу',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(89,30,'Нет и не ищу',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(90,31,'Backend-разработка',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(91,31,'Frontend-разработка',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(92,31,'Мобильная разработка',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(93,31,'Тестирование (QA)',4,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(94,31,'DevOps',5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(95,31,'Анализ данных',6,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(96,32,'До 300 000 ₸',1,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(97,32,'300 000 – 500 000 ₸',2,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(98,32,'500 000 – 800 000 ₸',3,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(99,32,'Больше 800 000 ₸',4,'2026-12-04 03:48:23','2026-12-04 03:48:23');
/*!40000 ALTER TABLE `question_options` ENABLE KEYS */;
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
  `type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `position` smallint unsigned NOT NULL,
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
INSERT INTO `questions` VALUES (1,1,'scale','Насколько в целом вы довольны курсом?',1,1,NULL,NULL,10,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(2,1,'single','Как вы оцениваете сложность практических заданий?',1,2,NULL,NULL,NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(3,1,'multiple','Какие темы курса оказались для вас наиболее полезными?',1,3,1,3,NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(4,1,'single','Сколько часов в неделю вы тратите на самостоятельную работу по курсу?',1,4,NULL,NULL,NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(5,1,'text','Что бы вы изменили в курсе?',0,5,NULL,NULL,NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(6,2,'single','Какой язык программирования вы считаете для себя основным?',1,1,NULL,NULL,NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(7,2,'multiple','Какими редакторами кода и IDE вы пользуетесь?',1,2,1,4,NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(8,2,'single','Пользуетесь ли вы ИИ-ассистентами при написании кода?',1,3,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(9,2,'multiple','Для каких задач вы применяете ИИ-ассистентов?',0,4,1,5,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(10,2,'scale','Насколько уверенно вы работаете с Git?',1,5,NULL,NULL,5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(11,2,'single','Какую СУБД вы используете чаще всего?',1,6,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(12,3,'single','Сколько человек проживает в вашей комнате?',1,1,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(13,3,'scale','Оцените чистоту мест общего пользования',1,2,NULL,NULL,5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(14,3,'scale','Оцените качество Wi-Fi в общежитии',1,3,NULL,NULL,5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(15,3,'multiple','Что нужно улучшить в первую очередь?',1,4,1,2,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(16,3,'text','Опишите проблему, с которой вы столкнулись (если есть)',0,5,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(17,4,'single','Как часто вы занимаетесь спортом?',1,1,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(18,4,'multiple','Какие секции вы хотели бы посещать?',1,2,1,3,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(19,4,'single','Сколько часов вы обычно спите в будние дни?',1,3,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(20,4,'scale','Оцените своё самочувствие во время сессии',0,4,NULL,NULL,10,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(21,5,'single','Как часто вы обедаете в столовой университета?',1,1,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(22,5,'scale','Оцените вкус блюд',1,2,NULL,NULL,5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(23,5,'scale','Оцените соотношение цены и качества',1,3,NULL,NULL,5,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(24,5,'multiple','Что бы вы хотели видеть в меню?',0,4,1,4,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(25,5,'text','Ваши пожелания столовой',0,5,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(26,6,'multiple','Какие мероприятия вы готовы посетить?',1,1,2,4,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(27,6,'single','Какое время проведения вам удобнее?',1,2,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(28,6,'single','Готовы ли вы помочь в организации?',1,3,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(29,6,'text','Предложите своё мероприятие',0,4,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(30,7,'single','Работаете ли вы сейчас?',1,1,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(31,7,'multiple','Какие направления вам интересны?',1,2,1,3,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(32,7,'single','Какую зарплату вы ожидаете на первой работе?',1,3,NULL,NULL,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(33,7,'scale','Насколько вы готовы к техническому собеседованию?',1,4,NULL,NULL,10,'2026-12-04 03:48:23','2026-12-04 03:48:23');
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `response_answer_options`
--

DROP TABLE IF EXISTS `response_answer_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `response_answer_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `response_answer_id` bigint unsigned NOT NULL,
  `option_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `response_answer_options_response_answer_id_option_id_unique` (`response_answer_id`,`option_id`),
  KEY `response_answer_options_option_id_index` (`option_id`),
  CONSTRAINT `response_answer_options_option_id_foreign` FOREIGN KEY (`option_id`) REFERENCES `question_options` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `response_answer_options_response_answer_id_foreign` FOREIGN KEY (`response_answer_id`) REFERENCES `response_answers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `response_answer_options`
--

LOCK TABLES `response_answer_options` WRITE;
/*!40000 ALTER TABLE `response_answer_options` DISABLE KEYS */;
/*!40000 ALTER TABLE `response_answer_options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `response_answers`
--

DROP TABLE IF EXISTS `response_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `response_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `response_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `value_number` tinyint unsigned DEFAULT NULL,
  `value_text` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `response_answers_response_id_question_id_unique` (`response_id`,`question_id`),
  KEY `response_answers_question_id_index` (`question_id`),
  CONSTRAINT `response_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `response_answers_response_id_foreign` FOREIGN KEY (`response_id`) REFERENCES `responses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `response_answers`
--

LOCK TABLES `response_answers` WRITE;
/*!40000 ALTER TABLE `response_answers` DISABLE KEYS */;
/*!40000 ALTER TABLE `response_answers` ENABLE KEYS */;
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
  `short_link_id` bigint unsigned DEFAULT NULL,
  `link_name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link_code` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `form_issue_id` bigint unsigned DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `submitted_at` timestamp NOT NULL,
  `duration_seconds` int unsigned NOT NULL,
  `is_suspicious` tinyint(1) NOT NULL DEFAULT '0',
  `is_excluded` tinyint(1) NOT NULL DEFAULT '0',
  `snapshot` json NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `responses_form_issue_id_unique` (`form_issue_id`),
  KEY `responses_poll_id_submitted_at_index` (`poll_id`,`submitted_at`),
  KEY `responses_poll_id_is_excluded_index` (`poll_id`,`is_excluded`),
  KEY `responses_poll_id_is_suspicious_index` (`poll_id`,`is_suspicious`),
  KEY `responses_short_link_id_index` (`short_link_id`),
  CONSTRAINT `responses_form_issue_id_foreign` FOREIGN KEY (`form_issue_id`) REFERENCES `form_issues` (`id`) ON DELETE SET NULL,
  CONSTRAINT `responses_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `responses_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE SET NULL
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
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('TLRJTLRqSvD5t4plCrMNlliNvmWy4kL0WAMH7uXj',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiSEhhZTRpb2NDYzVtMkxhaXdYWGt6ZW80RVNrUlFVeW9MclZvcGQyRSI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjE6e3M6MzoidXJsIjtzOjMzOiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvYWRtaW4vcG9sbHMiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO30=',1796374517);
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
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_uses` int unsigned DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `opens_count` int unsigned NOT NULL DEFAULT '0',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `short_links_code_unique` (`code`),
  KEY `short_links_poll_id_index` (`poll_id`),
  CONSTRAINT `short_links_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `short_links`
--

LOCK TABLES `short_links` WRITE;
/*!40000 ALTER TABLE `short_links` DISABLE KEYS */;
INSERT INTO `short_links` VALUES (1,1,'Демо: опубликованный опрос','bcdfghjkl',NULL,NULL,1,0,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(2,5,'Демо: закрытый опрос','mnpqrstvw',NULL,NULL,1,0,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23'),(3,7,'Демо: черновик','wxzbcdfgh',NULL,NULL,1,0,NULL,'2026-12-04 03:48:23','2026-12-04 03:48:23');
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
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `login` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'analyst',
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
INSERT INTO `users` VALUES (1,'Администратор','admin','$2y$12$3anHsBcrEb72TYHLvPvpZuP2fko7O9nKMNKv1dveZSYMCTyMzIsei','admin',NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22'),(2,'Аналитик','analyst','$2y$12$pN7VmFCfjy5mjLpRAwkH5erO.E1Ktwz5oD1EPCB8IDbW5GxMU7.My','analyst',NULL,'2026-12-04 03:48:22','2026-12-04 03:48:22');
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

-- Dump completed on 2026-12-04 14:03:08
