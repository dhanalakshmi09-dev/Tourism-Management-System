-- MySQL dump 10.13  Distrib 8.0.42, for Win64 (x86_64)
--
-- Host: localhost    Database: tourism_db
-- ------------------------------------------------------
-- Server version	8.0.41

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('booking','system') DEFAULT 'booking',
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,2,'Booking Cancelled','You cancelled booking #2 for package \\\"Rajasthan Royal Tour\\\".','booking',0,'2025-09-27 10:16:35'),(2,2,'Booking Submitted','Your booking #3 has been submitted and is pending confirmation.','booking',0,'2025-09-27 10:17:10'),(3,2,'Payment Successful','Your payment for booking #3 (Goa Beach Paradise) was successful.','booking',0,'2025-09-27 11:28:27'),(4,2,'Booking Submitted','Your booking #4 has been submitted and is pending confirmation.','booking',0,'2025-09-27 11:29:29'),(5,3,'Booking Submitted','Your booking #5 has been submitted and is pending confirmation.','booking',0,'2025-09-27 11:33:43'),(6,3,'Booking Confirmed','Your booking #5 for package \"MYSORE\" has been confirmed.','booking',0,'2025-09-27 11:41:49'),(7,1,'Booking Cancelled','Your booking #1 for package \"munnar\" has been cancelled.','booking',0,'2025-09-27 11:41:54'),(8,3,'Payment Successful','Your payment for booking #5 (MYSORE) was successful.','booking',0,'2025-09-27 11:42:43'),(9,3,'Booking Submitted','Your booking #6 has been submitted and is pending confirmation.','booking',0,'2025-09-27 11:58:09'),(10,2,'Booking Cancelled','You cancelled booking #4 for package \\\"munnar\\\".','booking',0,'2025-09-27 12:02:42'),(11,2,'Booking Submitted','Your booking #7 has been submitted and is pending confirmation.','booking',0,'2025-09-27 12:03:33'),(12,2,'Booking Cancelled','You cancelled booking #7 for package \\\"Rajasthan Royal Tour\\\".','booking',0,'2025-09-27 12:03:42'),(13,3,'Booking Confirmed','Your booking #6 for package \"Goa Beach Paradise\" has been confirmed.','booking',0,'2025-09-27 12:05:47'),(14,3,'Payment Successful','Your payment for booking #6 (Goa Beach Paradise) was successful.','booking',0,'2025-09-27 12:11:10'),(15,3,'Booking Submitted','Your booking #8 has been submitted and is pending confirmation.','booking',0,'2025-09-27 12:18:12'),(16,3,'Booking Cancelled','You cancelled booking #8 for package \\\"MYSORE\\\".','booking',0,'2025-09-27 12:18:29');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-27 18:13:14
