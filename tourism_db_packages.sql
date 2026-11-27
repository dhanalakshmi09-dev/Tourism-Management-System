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
-- Table structure for table `packages`
--

DROP TABLE IF EXISTS `packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `packages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `package_name` varchar(255) NOT NULL,
  `destination` varchar(255) NOT NULL,
  `duration` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text,
  `image_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packages`
--

LOCK TABLES `packages` WRITE;
/*!40000 ALTER TABLE `packages` DISABLE KEYS */;
INSERT INTO `packages` VALUES (1,'Goa Beach Paradise','Goa, India','5 Days 4 Nights',15000.00,'Enjoy the beautiful beaches of Goa with luxury accommodation and water sports activities.','https://via.placeholder.com/400x300?text=Goa+Beach','2025-09-26 11:46:46','2025-09-26 11:46:46'),(2,'Kerala Backwaters','Kerala, India','7 Days 6 Nights',25000.00,'Experience the serene backwaters of Kerala with houseboat stay and Ayurvedic treatments.','https://via.placeholder.com/400x300?text=Kerala+Backwaters','2025-09-26 11:46:46','2025-09-26 11:46:46'),(3,'Rajasthan Royal Tour','Rajasthan, India','10 Days 9 Nights',35000.00,'Explore the royal palaces and forts of Rajasthan with cultural performances and camel safari.','/tourism/uploads/packages/intern1-1758972712-70176e.jpg','2025-09-26 11:46:46','2025-09-27 11:31:52'),(4,'munnar','kerala','30hr',20000.00,'hi','http://localhost:81/tourism/admin/manage_packages.php','2025-09-26 11:49:13','2025-09-26 11:49:13'),(5,'munnar','kerala','30hr',2000000.00,'food quality','/tourism/uploads/packages/screenshot-111--1758968366-c21341.png','2025-09-27 10:19:26','2025-09-27 10:19:26'),(7,'MYSORE','MYSORE','5 DAYS',5000.00,'MYSORE','/tourism/uploads/packages/intern1-1758972692-0d2af2.jpg','2025-09-27 11:31:32','2025-09-27 11:31:32');
/*!40000 ALTER TABLE `packages` ENABLE KEYS */;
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
