-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: universal_model_builder
-- ------------------------------------------------------
-- Server version	8.4.13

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
-- Table structure for table `attribute_definitions`
--

DROP TABLE IF EXISTS `attribute_definitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attribute_definitions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ определения показателя',
  `entity_definition_id` bigint unsigned NOT NULL COMMENT 'Определение сущности, которой принадлежит показатель',
  `name` varchar(150) NOT NULL COMMENT 'Название показателя, например Скорость',
  `code` varchar(64) NOT NULL COMMENT 'Системный код для формул, например speed',
  `data_type` varchar(20) NOT NULL DEFAULT 'NUMBER' COMMENT 'Тип данных; в MVP поддерживается NUMBER',
  `unit` varchar(32) DEFAULT NULL COMMENT 'Единица измерения, например км/ч',
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attr_defs_entity_name` (`entity_definition_id`,`name`),
  UNIQUE KEY `uq_attr_defs_entity_code` (`entity_definition_id`,`code`),
  UNIQUE KEY `uq_attr_defs_id_entity` (`id`,`entity_definition_id`),
  CONSTRAINT `fk_attr_defs_entity` FOREIGN KEY (`entity_definition_id`) REFERENCES `entity_definitions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_attr_defs_data_type` CHECK ((`data_type` = _utf8mb4'NUMBER'))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Описания показателей, доступных у каждого типа сущности';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attribute_definitions`
--

LOCK TABLES `attribute_definitions` WRITE;
/*!40000 ALTER TABLE `attribute_definitions` DISABLE KEYS */;
INSERT INTO `attribute_definitions` VALUES (1,1,'Скорость','speed','NUMBER','км/ч','2026-11-05 01:31:15.000000'),(2,1,'Время','duration','NUMBER','ч','2026-11-05 01:31:15.000000'),(3,3,'Возраст','age','NUMBER','лет','2026-11-06 02:46:15.000000'),(4,3,'Стаж','experience','NUMBER','лет','2026-11-06 02:46:59.000000'),(5,3,'Зарплата','salary','NUMBER','руб.','2026-11-06 02:47:22.000000'),(6,4,'Средний балл','average_grade','NUMBER',NULL,'2026-11-06 02:47:57.000000'),(7,5,'Вместимость','capacity','NUMBER','м2','2026-11-07 02:33:54.000000'),(8,1,'Площадь','car_area','NUMBER','м2','2026-11-07 02:34:53.000000');
/*!40000 ALTER TABLE `attribute_definitions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `calculation_runs`
--

DROP TABLE IF EXISTS `calculation_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `calculation_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ запуска вычисления',
  `formula_id` bigint unsigned NOT NULL COMMENT 'Выполненная формула',
  `entity_instance_id` bigint unsigned DEFAULT NULL COMMENT 'Экземпляр основной сущности; NULL для группового расчёта',
  `entity_definition_id` bigint unsigned NOT NULL COMMENT 'Техническое поле для проверки соответствия формулы и экземпляра',
  `executed_by_user_id` bigint unsigned NOT NULL COMMENT 'Пользователь, запустивший вычисление',
  `expression_snapshot` text NOT NULL COMMENT 'Копия выражения на момент вычисления',
  `inputs_snapshot` json NOT NULL COMMENT 'JSON со значениями переменных и ID использованных измерений',
  `result_value` decimal(30,10) DEFAULT NULL COMMENT 'Числовой результат успешного вычисления',
  `status` varchar(20) NOT NULL COMMENT 'Статус: SUCCESS или ERROR',
  `error_message` text COMMENT 'Описание ошибки, если вычисление завершилось неуспешно',
  `calculated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время вычисления (UTC)',
  PRIMARY KEY (`id`),
  KEY `idx_calculation_runs_instance_date` (`entity_instance_id`,`calculated_at`),
  KEY `idx_calculation_runs_formula_date` (`formula_id`,`calculated_at`),
  KEY `idx_calculation_runs_executor` (`executed_by_user_id`),
  KEY `idx_calculation_runs_formula_type` (`formula_id`,`entity_definition_id`),
  KEY `idx_calculation_runs_instance_type` (`entity_instance_id`,`entity_definition_id`),
  CONSTRAINT `fk_calculation_runs_executor` FOREIGN KEY (`executed_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_calculation_runs_formula_type` FOREIGN KEY (`formula_id`, `entity_definition_id`) REFERENCES `formulas` (`id`, `entity_definition_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_calculation_runs_instance_type` FOREIGN KEY (`entity_instance_id`, `entity_definition_id`) REFERENCES `entity_instances` (`id`, `entity_definition_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_calculation_runs_status` CHECK ((((`status` = _utf8mb4'SUCCESS') and (`result_value` is not null) and (`error_message` is null)) or ((`status` = _utf8mb4'ERROR') and (`result_value` is null) and (`error_message` is not null))))
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='История вычислений, включая снимки формулы и использованных входных значений';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `calculation_runs`
--

LOCK TABLES `calculation_runs` WRITE;
/*!40000 ALTER TABLE `calculation_runs` DISABLE KEYS */;
INSERT INTO `calculation_runs` VALUES (1,1,1,1,1,'speed * duration','{\"variables\": {\"speed\": \"120.000000\", \"duration\": \"2.000000\"}, \"measurements\": {\"speed\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"120.000000\", \"measurement_id\": \"1\"}, \"duration\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"2.000000\", \"measurement_id\": \"2\"}}, \"entity_instance_id\": \"1\"}',240.0000000000,'SUCCESS',NULL,'2026-11-05 01:45:48.000000'),(2,1,2,1,1,'speed * duration','{\"variables\": [], \"measurements\": [], \"calculation_error\": \"Нет измерений для показателя \\\"Время\\\" (duration).\", \"entity_instance_id\": \"2\"}',NULL,'ERROR','Нет измерений для показателя \"Время\" (duration).','2026-11-06 03:57:23.000000'),(3,1,1,1,1,'speed * duration','{\"variables\": {\"speed\": \"120.000000\", \"duration\": \"2.000000\"}, \"measurements\": {\"speed\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"120.000000\", \"measurement_id\": \"1\"}, \"duration\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"2.000000\", \"measurement_id\": \"2\"}}, \"entity_instance_id\": \"1\"}',240.0000000000,'SUCCESS',NULL,'2026-11-06 03:57:32.000000'),(4,2,1,1,1,'speed * duration * 2','{\"variables\": {\"speed\": \"120.000000\", \"duration\": \"2.000000\"}, \"measurements\": {\"speed\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"120.000000\", \"measurement_id\": \"1\"}, \"duration\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"2.000000\", \"measurement_id\": \"2\"}}, \"entity_instance_id\": \"1\"}',480.0000000000,'SUCCESS',NULL,'2026-11-06 03:59:15.000000'),(5,1,2,1,1,'speed * duration','{\"variables\": {\"speed\": \"135.000000\", \"duration\": \"2.000000\"}, \"measurements\": {\"speed\": {\"measured_at\": \"2026-11-05 07:10:00.000000\", \"numeric_value\": \"135.000000\", \"measurement_id\": \"5\"}, \"duration\": {\"measured_at\": \"2026-11-06 03:59:00.000000\", \"numeric_value\": \"2.000000\", \"measurement_id\": \"7\"}}, \"entity_instance_id\": \"2\"}',270.0000000000,'SUCCESS',NULL,'2026-11-06 04:00:00.000000'),(6,3,3,5,1,'capacity/car_area','{\"scope\": \"CROSS_ENTITY\", \"inputs\": {\"capacity\": {\"unit\": \"м2\", \"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"200.000000\", \"attribute_name\": \"Вместимость\", \"measurement_id\": \"9\", \"entity_instance_id\": \"3\", \"entity_definition_id\": \"5\", \"entity_instance_name\": \"Гараж №1\", \"entity_definition_name\": \"Гараж\", \"attribute_definition_id\": \"7\"}, \"car_area\": {\"unit\": \"м2\", \"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"20.000000\", \"attribute_name\": \"Площадь\", \"measurement_id\": \"8\", \"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\", \"attribute_definition_id\": \"8\"}}, \"variables\": {\"capacity\": \"200.000000\", \"car_area\": \"20.000000\"}, \"measurements\": {\"capacity\": {\"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"200.000000\", \"measurement_id\": \"9\"}, \"car_area\": {\"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"20.000000\", \"measurement_id\": \"8\"}}, \"primary_instance\": {\"entity_instance_id\": \"3\", \"entity_definition_id\": \"5\", \"entity_instance_name\": \"Гараж №1\", \"entity_definition_name\": \"Гараж\"}, \"entity_instance_id\": \"3\", \"selected_instances\": {\"1\": {\"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\"}, \"5\": {\"entity_instance_id\": \"3\", \"entity_definition_id\": \"5\", \"entity_instance_name\": \"Гараж №1\", \"entity_definition_name\": \"Гараж\"}}}',10.0000000000,'SUCCESS',NULL,'2026-11-07 02:36:59.000000'),(7,1,1,1,1,'speed * duration','{\"scope\": \"INSTANCE\", \"inputs\": {\"speed\": {\"unit\": \"км/ч\", \"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"120.000000\", \"attribute_name\": \"Скорость\", \"measurement_id\": \"1\", \"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\", \"attribute_definition_id\": \"1\"}, \"duration\": {\"unit\": \"ч\", \"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"2.000000\", \"attribute_name\": \"Время\", \"measurement_id\": \"2\", \"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\", \"attribute_definition_id\": \"2\"}}, \"variables\": {\"speed\": \"120.000000\", \"duration\": \"2.000000\"}, \"measurements\": {\"speed\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"120.000000\", \"measurement_id\": \"1\"}, \"duration\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"2.000000\", \"measurement_id\": \"2\"}}, \"primary_instance\": {\"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\"}, \"entity_instance_id\": \"1\", \"selected_instances\": {\"1\": {\"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\"}}}',240.0000000000,'SUCCESS',NULL,'2026-11-07 02:37:56.000000'),(9,5,NULL,1,1,'AVG(speed)','{\"scope\": \"COLLECTION\", \"inputs\": {\"speed\": {\"unit\": \"км/ч\", \"items\": [{\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"120.000000\", \"measurement_id\": \"1\", \"entity_instance_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\"}, {\"measured_at\": \"2026-11-07 03:16:00.000000\", \"numeric_value\": \"150.000000\", \"measurement_id\": \"10\", \"entity_instance_id\": \"4\", \"entity_instance_name\": \"McLaren F1\"}, {\"measured_at\": \"2026-11-07 03:16:00.000000\", \"numeric_value\": \"135.000000\", \"measurement_id\": \"11\", \"entity_instance_id\": \"5\", \"entity_instance_name\": \"Red Bull F1\"}], \"attribute_name\": \"Скорость\", \"entity_definition_id\": \"1\", \"entity_definition_name\": \"Машина\", \"attribute_definition_id\": \"1\"}}, \"variables\": {\"speed\": [\"120\", \"150\", \"135\"]}, \"measurements\": {\"speed\": [{\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"120.000000\", \"measurement_id\": \"1\", \"entity_instance_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\"}, {\"measured_at\": \"2026-11-07 03:16:00.000000\", \"numeric_value\": \"150.000000\", \"measurement_id\": \"10\", \"entity_instance_id\": \"4\", \"entity_instance_name\": \"McLaren F1\"}, {\"measured_at\": \"2026-11-07 03:16:00.000000\", \"numeric_value\": \"135.000000\", \"measurement_id\": \"11\", \"entity_instance_id\": \"5\", \"entity_instance_name\": \"Red Bull F1\"}]}, \"instance_count\": 3, \"selected_instances\": [{\"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\"}, {\"entity_instance_id\": \"4\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"McLaren F1\", \"entity_definition_name\": \"Машина\"}, {\"entity_instance_id\": \"5\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Red Bull F1\", \"entity_definition_name\": \"Машина\"}], \"entity_definition_id\": \"1\", \"entity_definition_name\": \"Машина\"}',135.0000000000,'SUCCESS',NULL,'2026-11-07 03:18:24.000000'),(10,1,1,1,1,'speed * duration','{\"scope\": \"INSTANCE\", \"inputs\": {\"speed\": {\"unit\": \"км/ч\", \"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"120.000000\", \"attribute_name\": \"Скорость\", \"measurement_id\": \"1\", \"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\", \"attribute_definition_id\": \"1\"}, \"duration\": {\"unit\": \"ч\", \"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"2.000000\", \"attribute_name\": \"Время\", \"measurement_id\": \"2\", \"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\", \"attribute_definition_id\": \"2\"}}, \"variables\": {\"speed\": \"120.000000\", \"duration\": \"2.000000\"}, \"measurements\": {\"speed\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"120.000000\", \"measurement_id\": \"1\"}, \"duration\": {\"measured_at\": \"2026-11-05 01:31:15.000000\", \"numeric_value\": \"2.000000\", \"measurement_id\": \"2\"}}, \"primary_instance\": {\"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\"}, \"entity_instance_id\": \"1\", \"selected_instances\": {\"1\": {\"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\"}}}',240.0000000000,'SUCCESS',NULL,'2026-11-07 03:19:04.000000'),(11,3,3,5,1,'capacity/car_area','{\"scope\": \"INSTANCE\", \"inputs\": {\"capacity\": {\"unit\": \"м2\", \"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"200.000000\", \"attribute_name\": \"Вместимость\", \"measurement_id\": \"9\", \"entity_instance_id\": \"3\", \"entity_definition_id\": \"5\", \"entity_instance_name\": \"Гараж №1\", \"entity_definition_name\": \"Гараж\", \"attribute_definition_id\": \"7\"}}, \"variables\": {\"capacity\": \"200.000000\"}, \"measurements\": {\"capacity\": {\"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"200.000000\", \"measurement_id\": \"9\"}}, \"primary_instance\": {\"entity_instance_id\": \"3\", \"entity_definition_id\": \"5\", \"entity_instance_name\": \"Гараж №1\", \"entity_definition_name\": \"Гараж\"}, \"calculation_error\": \"Нет измерений показателя \\\"Площадь\\\" для объекта \\\"Ferrari F2\\\".\", \"entity_instance_id\": \"3\", \"selected_instances\": {\"1\": {\"entity_instance_id\": \"2\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F2\", \"entity_definition_name\": \"Машина\"}, \"5\": {\"entity_instance_id\": \"3\", \"entity_definition_id\": \"5\", \"entity_instance_name\": \"Гараж №1\", \"entity_definition_name\": \"Гараж\"}}}',NULL,'ERROR','Нет измерений показателя \"Площадь\" для объекта \"Ferrari F2\".','2026-11-07 03:19:29.000000'),(12,3,3,5,1,'capacity/car_area','{\"scope\": \"CROSS_ENTITY\", \"inputs\": {\"capacity\": {\"unit\": \"м2\", \"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"200.000000\", \"attribute_name\": \"Вместимость\", \"measurement_id\": \"9\", \"entity_instance_id\": \"3\", \"entity_definition_id\": \"5\", \"entity_instance_name\": \"Гараж №1\", \"entity_definition_name\": \"Гараж\", \"attribute_definition_id\": \"7\"}, \"car_area\": {\"unit\": \"м2\", \"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"20.000000\", \"attribute_name\": \"Площадь\", \"measurement_id\": \"8\", \"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\", \"attribute_definition_id\": \"8\"}}, \"variables\": {\"capacity\": \"200.000000\", \"car_area\": \"20.000000\"}, \"measurements\": {\"capacity\": {\"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"200.000000\", \"measurement_id\": \"9\"}, \"car_area\": {\"measured_at\": \"2026-11-07 02:35:00.000000\", \"numeric_value\": \"20.000000\", \"measurement_id\": \"8\"}}, \"primary_instance\": {\"entity_instance_id\": \"3\", \"entity_definition_id\": \"5\", \"entity_instance_name\": \"Гараж №1\", \"entity_definition_name\": \"Гараж\"}, \"entity_instance_id\": \"3\", \"selected_instances\": {\"1\": {\"entity_instance_id\": \"1\", \"entity_definition_id\": \"1\", \"entity_instance_name\": \"Ferrari F1\", \"entity_definition_name\": \"Машина\"}, \"5\": {\"entity_instance_id\": \"3\", \"entity_definition_id\": \"5\", \"entity_instance_name\": \"Гараж №1\", \"entity_definition_name\": \"Гараж\"}}}',10.0000000000,'SUCCESS',NULL,'2026-11-07 03:19:36.000000');
/*!40000 ALTER TABLE `calculation_runs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `domains`
--

DROP TABLE IF EXISTS `domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `domains` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ предметной области',
  `organization_id` bigint unsigned NOT NULL COMMENT 'Организация-владелец области',
  `created_by_user_id` bigint unsigned NOT NULL COMMENT 'Пользователь, создавший область',
  `name` varchar(150) NOT NULL COMMENT 'Название предметной области',
  `description` text COMMENT 'Описание предметной области',
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_domains_org_name` (`organization_id`,`name`),
  KEY `idx_domains_creator` (`created_by_user_id`),
  CONSTRAINT `fk_domains_creator` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_domains_organization` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Предметные области, принадлежащие организациям';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `domains`
--

LOCK TABLES `domains` WRITE;
/*!40000 ALTER TABLE `domains` DISABLE KEYS */;
INSERT INTO `domains` VALUES (1,1,1,'Автогонки','Демонстрационная предметная область','2026-11-05 01:31:15.000000'),(3,1,1,'Больница','Про больницу','2026-11-05 22:34:11.000000'),(5,1,1,'Дайвинг',NULL,'2026-11-05 22:43:32.000000'),(7,1,1,'Школа',NULL,'2026-11-06 01:20:46.000000'),(8,3,3,'Баскетбол',NULL,'2026-11-07 05:21:26.000000');
/*!40000 ALTER TABLE `domains` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `entity_definitions`
--

DROP TABLE IF EXISTS `entity_definitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `entity_definitions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ определения сущности',
  `domain_id` bigint unsigned NOT NULL COMMENT 'Предметная область',
  `name` varchar(150) NOT NULL COMMENT 'Название типа сущности, например Машина',
  `description` text COMMENT 'Описание типа сущности',
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_entity_defs_domain_name` (`domain_id`,`name`),
  UNIQUE KEY `uq_entity_defs_id_domain` (`id`,`domain_id`),
  CONSTRAINT `fk_entity_defs_domain` FOREIGN KEY (`domain_id`) REFERENCES `domains` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Определения сущностей, созданные внутри предметных областей';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `entity_definitions`
--

LOCK TABLES `entity_definitions` WRITE;
/*!40000 ALTER TABLE `entity_definitions` DISABLE KEYS */;
INSERT INTO `entity_definitions` VALUES (1,1,'Машина','Гоночный автомобиль','2026-11-05 01:31:15.000000'),(3,7,'Учитель',NULL,'2026-11-06 01:21:36.000000'),(4,7,'Ученик',NULL,'2026-11-06 02:47:39.000000'),(5,1,'Гараж',NULL,'2026-11-07 02:33:22.000000');
/*!40000 ALTER TABLE `entity_definitions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `entity_instances`
--

DROP TABLE IF EXISTS `entity_instances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `entity_instances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ экземпляра сущности',
  `entity_definition_id` bigint unsigned NOT NULL COMMENT 'Тип сущности, по которому создан экземпляр',
  `name` varchar(150) NOT NULL COMMENT 'Название конкретного объекта, например Ferrari F1',
  `description` text COMMENT 'Описание конкретного объекта',
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_entity_instances_type_name` (`entity_definition_id`,`name`),
  UNIQUE KEY `uq_entity_instances_id_type` (`id`,`entity_definition_id`),
  CONSTRAINT `fk_entity_instances_definition` FOREIGN KEY (`entity_definition_id`) REFERENCES `entity_definitions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Конкретные объекты, созданные на основе определений сущностей';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `entity_instances`
--

LOCK TABLES `entity_instances` WRITE;
/*!40000 ALTER TABLE `entity_instances` DISABLE KEYS */;
INSERT INTO `entity_instances` VALUES (1,1,'Ferrari F1','Демонстрационный гоночный автомобиль','2026-11-05 01:31:15.000000'),(2,1,'Ferrari F2',NULL,'2026-11-06 03:09:41.000000'),(3,5,'Гараж №1',NULL,'2026-11-07 02:35:33.000000'),(4,1,'McLaren F1',NULL,'2026-11-07 03:15:52.000000'),(5,1,'Red Bull F1',NULL,'2026-11-07 03:16:13.000000');
/*!40000 ALTER TABLE `entity_instances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `formula_inputs`
--

DROP TABLE IF EXISTS `formula_inputs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `formula_inputs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ входного параметра формулы',
  `formula_id` bigint unsigned NOT NULL COMMENT 'Формула',
  `attribute_definition_id` bigint unsigned NOT NULL COMMENT 'Показатель, используемый формулой',
  `entity_definition_id` bigint unsigned NOT NULL COMMENT 'Техническое поле для проверки принадлежности показателя формуле',
  `variable_name` varchar(64) NOT NULL COMMENT 'Имя переменной в выражении, например speed',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_formula_inputs_variable` (`formula_id`,`variable_name`),
  UNIQUE KEY `uq_formula_inputs_attribute` (`formula_id`,`attribute_definition_id`),
  KEY `idx_formula_inputs_attribute_type` (`attribute_definition_id`,`entity_definition_id`),
  CONSTRAINT `FK_E5E729DA50A6386` FOREIGN KEY (`formula_id`) REFERENCES `formulas` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_formula_inputs_attribute_type` FOREIGN KEY (`attribute_definition_id`, `entity_definition_id`) REFERENCES `attribute_definitions` (`id`, `entity_definition_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Связь формул с используемыми показателями и именами переменных';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `formula_inputs`
--

LOCK TABLES `formula_inputs` WRITE;
/*!40000 ALTER TABLE `formula_inputs` DISABLE KEYS */;
INSERT INTO `formula_inputs` VALUES (1,1,1,1,'speed'),(2,1,2,1,'duration'),(5,2,2,1,'duration'),(6,2,1,1,'speed'),(7,3,7,5,'capacity'),(8,3,8,1,'car_area'),(11,5,1,1,'speed');
/*!40000 ALTER TABLE `formula_inputs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `formulas`
--

DROP TABLE IF EXISTS `formulas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `formulas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ формулы',
  `entity_definition_id` bigint unsigned NOT NULL COMMENT 'Тип сущности, для экземпляров которого предназначена формула',
  `created_by_user_id` bigint unsigned NOT NULL COMMENT 'Пользователь, создавший формулу',
  `name` varchar(150) NOT NULL COMMENT 'Название формулы',
  `expression` text NOT NULL COMMENT 'Выражение, например speed * duration',
  `result_unit` varchar(32) DEFAULT NULL COMMENT 'Единица измерения результата, например км',
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_formulas_type_name` (`entity_definition_id`,`name`),
  UNIQUE KEY `uq_formulas_id_type` (`id`,`entity_definition_id`),
  KEY `idx_formulas_creator` (`created_by_user_id`),
  CONSTRAINT `fk_formulas_creator` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_formulas_entity_definition` FOREIGN KEY (`entity_definition_id`) REFERENCES `entity_definitions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Пользовательские математические формулы для определений сущностей';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `formulas`
--

LOCK TABLES `formulas` WRITE;
/*!40000 ALTER TABLE `formulas` DISABLE KEYS */;
INSERT INTO `formulas` VALUES (1,1,1,'Расстояние','speed * duration','км','2026-11-05 01:45:48.000000'),(2,1,1,'Удвоенное расстояние','speed * duration * 2','км','2026-11-06 03:58:50.000000'),(3,5,1,'Количество машин в гараже','capacity/car_area','машин','2026-11-07 02:36:53.000000'),(5,1,1,'Средняя скорость машин','AVG(speed)','км/ч','2026-11-07 03:18:07.000000');
/*!40000 ALTER TABLE `formulas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `measurements`
--

DROP TABLE IF EXISTS `measurements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `measurements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ измерения',
  `entity_instance_id` bigint unsigned NOT NULL COMMENT 'Экземпляр сущности, у которого выполнено измерение',
  `attribute_definition_id` bigint unsigned NOT NULL COMMENT 'Измеряемый показатель',
  `entity_definition_id` bigint unsigned NOT NULL COMMENT 'Техническое поле для проверки принадлежности экземпляра и показателя одному типу сущности',
  `created_by_user_id` bigint unsigned NOT NULL COMMENT 'Пользователь, записавший измерение',
  `numeric_value` decimal(20,6) NOT NULL COMMENT 'Числовое значение измерения',
  `measured_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Момент фактического измерения (UTC)',
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Момент сохранения записи в БД (UTC)',
  PRIMARY KEY (`id`),
  KEY `idx_measurements_latest` (`entity_instance_id`,`attribute_definition_id`,`measured_at`,`id`),
  KEY `idx_measurements_instance_type` (`entity_instance_id`,`entity_definition_id`),
  KEY `idx_measurements_attribute_type` (`attribute_definition_id`,`entity_definition_id`),
  KEY `idx_measurements_creator` (`created_by_user_id`),
  CONSTRAINT `fk_measurements_attribute_type` FOREIGN KEY (`attribute_definition_id`, `entity_definition_id`) REFERENCES `attribute_definitions` (`id`, `entity_definition_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_measurements_creator` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_measurements_instance_type` FOREIGN KEY (`entity_instance_id`, `entity_definition_id`) REFERENCES `entity_instances` (`id`, `entity_definition_id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='История числовых измерений показателей экземпляров сущностей';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `measurements`
--

LOCK TABLES `measurements` WRITE;
/*!40000 ALTER TABLE `measurements` DISABLE KEYS */;
INSERT INTO `measurements` VALUES (1,1,1,1,1,120.000000,'2026-11-05 01:31:15.000000','2026-11-05 01:31:15.000000'),(2,1,2,1,1,2.000000,'2026-11-05 01:31:15.000000','2026-11-05 01:31:15.000000'),(3,2,1,1,1,100.000000,'2026-11-05 07:00:00.000000','2026-11-06 03:10:31.000000'),(4,2,1,1,1,120.000000,'2026-11-05 07:05:00.000000','2026-11-06 03:10:44.000000'),(5,2,1,1,1,135.000000,'2026-11-05 07:10:00.000000','2026-11-06 03:11:38.000000'),(6,2,1,1,1,150.000000,'2026-11-04 23:27:00.000000','2026-11-06 03:25:24.000000'),(7,2,2,1,1,2.000000,'2026-11-06 03:59:00.000000','2026-11-06 03:59:42.000000'),(8,1,8,1,1,20.000000,'2026-11-07 02:35:00.000000','2026-11-07 02:35:14.000000'),(9,3,7,5,1,200.000000,'2026-11-07 02:35:00.000000','2026-11-07 02:35:40.000000'),(10,4,1,1,1,150.000000,'2026-11-07 03:16:00.000000','2026-11-07 03:16:04.000000'),(11,5,1,1,1,135.000000,'2026-11-07 03:16:00.000000','2026-11-07 03:16:23.000000');
/*!40000 ALTER TABLE `measurements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `organization_members`
--

DROP TABLE IF EXISTS `organization_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organization_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ записи участия',
  `organization_id` bigint unsigned NOT NULL COMMENT 'Организация',
  `user_id` bigint unsigned NOT NULL COMMENT 'Участник организации',
  `role` varchar(20) NOT NULL DEFAULT 'MEMBER' COMMENT 'Роль: ADMIN или MEMBER',
  `joined_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата вступления (UTC)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_org_members_org_user` (`organization_id`,`user_id`),
  KEY `idx_org_members_user` (`user_id`),
  CONSTRAINT `fk_org_members_organization` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_org_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `chk_org_members_role` CHECK ((`role` in (_utf8mb4'ADMIN',_utf8mb4'MEMBER')))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Участники организаций и их роли';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `organization_members`
--

LOCK TABLES `organization_members` WRITE;
/*!40000 ALTER TABLE `organization_members` DISABLE KEYS */;
INSERT INTO `organization_members` VALUES (1,1,1,'ADMIN','2026-11-05 01:04:43.000000'),(2,2,2,'ADMIN','2026-11-07 05:08:41.000000'),(3,3,3,'ADMIN','2026-11-07 05:20:53.000000');
/*!40000 ALTER TABLE `organization_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `organizations`
--

DROP TABLE IF EXISTS `organizations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organizations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ организации',
  `created_by_user_id` bigint unsigned NOT NULL COMMENT 'Пользователь, создавший организацию',
  `name` varchar(150) NOT NULL COMMENT 'Название организации',
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',
  PRIMARY KEY (`id`),
  KEY `idx_organizations_creator` (`created_by_user_id`),
  CONSTRAINT `fk_organizations_creator` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Организации — пространства совместной работы пользователей';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `organizations`
--

LOCK TABLES `organizations` WRITE;
/*!40000 ALTER TABLE `organizations` DISABLE KEYS */;
INSERT INTO `organizations` VALUES (1,1,'Тестовая организация','2026-11-05 01:04:43.000000'),(2,2,'Моя первая организация','2026-11-07 05:08:41.000000'),(3,3,'Моя первая организация','2026-11-07 05:20:53.000000');
/*!40000 ALTER TABLE `organizations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ пользователя',
  `email` varchar(180) NOT NULL COMMENT 'Уникальный адрес электронной почты',
  `password_hash` varchar(255) NOT NULL COMMENT 'Хеш пароля, созданный Symfony PasswordHasher',
  `full_name` varchar(150) NOT NULL COMMENT 'Отображаемое имя пользователя',
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время регистрации (UTC)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Пользователи приложения';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'demo@example.com','$2y$13$Q/hqSxcoTr6iOOGSfFXxHOKO9MdH/aF48CbToKEAmOW6lZ.RV6hNi','Демо пользователь','2026-11-05 01:04:43.000000'),(2,'ivan@example.com','$2y$13$SpyqnrN13eulyJOpGyHVBeItlfoLo1Rnm5kqjOBg5J4Uy5tAxByhy','Иван Иванов','2026-11-07 05:08:41.000000'),(3,'anton@example.com','$2y$13$evSH5xOBQWhD/wEI4ssv6ujhC5bRz9RjmlHCD6NzFRJR6PsFiEg1S','Антон Антонов','2026-11-07 05:20:52.000000');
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

-- Dump completed on 2026-11-08  4:24:16
