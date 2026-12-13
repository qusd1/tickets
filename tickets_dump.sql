-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: tickets_db
-- ------------------------------------------------------
-- Server version	8.0.30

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
-- Table structure for table `comments`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comments` (
  `Id` int NOT NULL AUTO_INCREMENT,
  `Message` text NOT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `User_ID` int NOT NULL,
  `Ticket_ID` int NOT NULL,
  PRIMARY KEY (`Id`),
  KEY `User_ID` (`User_ID`),
  KEY `Ticket_ID` (`Ticket_ID`),
  CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `users` (`Id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`Ticket_ID`) REFERENCES `tickets` (`Id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments`
--

LOCK TABLES `comments` WRITE;
/*!40000 ALTER TABLE `comments` DISABLE KEYS */;
INSERT INTO `comments` VALUES (1,'Ведутся тех работы','2026-12-08 19:34:58',5,1),(2,'Когда примерно закончатся технические работы?','2026-12-08 19:34:58',1,1),(3,'Работы будут завершены в течение часа','2026-12-08 19:34:58',5,1),(4,'Спасибо, портал снова работает','2026-12-08 19:34:58',1,1),(5,'Проверьте подключение компьютера к сети питания','2026-12-08 19:34:58',5,2),(6,'Проверил, компьютер всё равно не включается','2026-12-08 19:34:58',3,2),(7,'Необходимо провести диагностику оборудования','2026-12-08 19:34:58',5,2),(8,'Попробуйте проверить кабель питания','2026-12-08 19:34:58',5,3),(9,'Проблема оказалась в кабеле, спасибо','2026-12-08 19:34:58',4,3),(10,'Заявка принята в обработку','2026-12-08 19:34:58',5,4),(11,'Попробуйте перезагрузить роутер','2026-12-08 19:34:58',5,5),(12,'Перезагрузка не помогла','2026-12-08 19:34:58',2,5),(13,'Попробуйте восстановить пароль','2026-12-08 19:34:58',5,6),(14,'Получилось войти в личный кабинет','2026-12-08 19:34:58',1,6),(15,'Драйвер принтера переустановлен, проблема устранена','2026-12-08 19:34:58',5,7),(16,'Ну че ты там исправил?','2026-12-13 20:25:10',13,10),(17,'Почему вам все равно','2026-12-13 22:44:51',14,11),(18,'Потому что','2026-12-13 22:50:39',5,11);
/*!40000 ALTER TABLE `comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tickets`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets` (
  `Id` int NOT NULL AUTO_INCREMENT,
  `Title` varchar(255) NOT NULL,
  `Ticket_Status` enum('new','in_work','updated','closed') NOT NULL DEFAULT 'new',
  `Description` text NOT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `User_ID` int NOT NULL,
  PRIMARY KEY (`Id`),
  KEY `idx_tickets_created` (`CreatedAt`),
  KEY `idx_tickets_status_created` (`Ticket_Status`,`CreatedAt`),
  KEY `idx_tickets_user_created` (`User_ID`,`CreatedAt`),
  KEY `idx_tickets_user_status_created` (`User_ID`,`Ticket_Status`,`CreatedAt`),
  CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `users` (`Id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets`
--

LOCK TABLES `tickets` WRITE;
/*!40000 ALTER TABLE `tickets` DISABLE KEYS */;
INSERT INTO `tickets` VALUES (1,'Не работает портал','closed','Захожу на портал и ничего не работает','2026-12-08 19:20:11','2026-12-08 20:03:58',1),(2,'Не работает пк','new','Включаю и ниче не происходит','2026-12-08 19:20:11','2026-12-08 19:20:11',3),(3,'Не работает пк','new','Включаю и ниче не происходит','2026-12-08 19:20:11','2026-12-08 19:20:11',4),(4,'Не работает пк','new','Включаю и ниче не происходит','2026-12-08 19:20:11','2026-12-08 19:20:11',3),(5,'Не работает интернет','new','Отсутствует подключение к интернету','2026-12-08 19:20:11','2026-12-08 19:20:11',2),(6,'Ошибка авторизации','in_work','Не получается войти в личный кабинет','2026-12-08 19:20:11','2026-12-08 19:20:11',1),(7,'Не работает принтер','closed','Принтер не отправляет документы на печать','2026-12-08 19:20:11','2026-12-08 19:20:11',3),(8,'Проблема с почтой','updated','Не приходят входящие письма','2026-12-08 19:20:11','2026-12-08 19:20:11',4),(9,'Медленная загрузка сайта','new','Страницы сайта загружаются слишком долго','2026-12-08 19:20:11','2026-12-08 19:20:11',2),(10,'Ничего не работает','new','ВОТ прям вообще ничего не але','2026-12-13 15:12:11','2026-12-13 15:12:11',13),(11,'Дорогие друзья','in_work','сесемасесе и прочее','2026-12-13 22:44:31','2026-12-13 22:50:45',14);
/*!40000 ALTER TABLE `tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `Id` int NOT NULL AUTO_INCREMENT,
  `Name` varchar(20) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Role` enum('reader','admin') NOT NULL DEFAULT 'reader',
  `PasswordsHash` varchar(255) NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `Email` (`Email`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Ivan','ivan@mail.ru','reader','qwerty'),(2,'Petr','petr@mail.ru','reader','ytrewq'),(3,'Oleg','oleg@mail.ru','reader','123456'),(4,'Artem','artem@mail.ru','reader','654321'),(5,'Ilya','ilya@mail.ru','admin','$2y$12$mdy9o7FTQCPAYNd818T5IutCO6AIB//tLmsD79FcTBeNJDVhKHsIO'),(6,'qusd1','afanasevila4182@gmail.com','reader','$2y$10$VP8YslYA9eEezJq2nQJxlu0DHtu15WBNMw1d9D6dd72rodX9v2VvC'),(8,'qusd1','afanasevila41822@gmail.com','reader','$2y$10$OvEKphhL/EHSFo3ePkHTIuVFIRJKu.HQqYMWht4rBs9lP7y8WSBEm'),(9,'TestUser','csrf1@example.com','reader','$2y$10$BFNL26RD/hIwogQCNkXAKuRwr8h.rTCgb2yrWD.F8.pfm7pGxUTm6'),(10,'TestUser','csrf2@example.com','reader','$2y$10$EOFZWVwzydIy1mDFZkIzwe1oeovkMGbR5SiAKsbveZUgHli4x4DsW'),(11,'TestUser3','example@example.com','reader','$2y$10$6qkVmFE40eOQAtvuj9k4UOWbafa58xWK/Fup0JESkOyToQs7x2Ize'),(12,'qusd1','qwerty@example.com','reader','$2y$10$NkLm9/54.uA6ogXPFXH8G.Efs2PChLSz8h/A.4XLAQlutqBtK1naK'),(13,'qusd1','qusd1@mail.ru','reader','$2y$10$2CU89VaM3bCULUF/QPOdAeu5U2sfiKUosHJmXApeGk0Mla/PDnmoq'),(14,'TestUser228','test228@mail.ru','reader','$2y$10$1ggsft8Bbn47LLE7VPqdSeG1.0fiJn4EYFnMq5tk0s58HNdg0KO8q');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'tickets_db'
--

--
-- Dumping routines for database 'tickets_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-13 22:57:18
