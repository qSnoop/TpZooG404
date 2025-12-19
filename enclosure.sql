-- phpMyAdmin SQL Dump
-- version 6.0.0-dev+20251015.833796a1df
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 21, 2025 at 12:35 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `zoo_oop`
--

-- --------------------------------------------------------

--
-- Table structure for table `enclosure`
--

CREATE TABLE `enclosure` (
  `id` int NOT NULL,
  `zoo_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cleanliness` enum('good','ok','bad') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'good',
  `type` enum('enclosure','aviary','aquarium') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'enclosure',
  `height` int DEFAULT NULL,
  `salinity` float DEFAULT NULL,
  `max_animals` int NOT NULL DEFAULT '6'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `enclosure`
--

INSERT INTO `enclosure` (`id`, `zoo_id`, `name`, `cleanliness`, `type`, `height`, `salinity`, `max_animals`) VALUES
(1, 1, 'Bear Valley', 'ok', 'enclosure', NULL, NULL, 6),
(2, 1, 'Sky Dome', 'bad', 'aviary', 18, NULL, 6),
(3, 1, 'Coral Reef Bay', 'good', 'aquarium', NULL, 32.5, 6);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `enclosure`
--
ALTER TABLE `enclosure`
  ADD PRIMARY KEY (`id`),
  ADD KEY `zoo_id` (`zoo_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `enclosure`
--
ALTER TABLE `enclosure`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `enclosure`
--
ALTER TABLE `enclosure`
  ADD CONSTRAINT `enclosure_ibfk_1` FOREIGN KEY (`zoo_id`) REFERENCES `zoo` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
