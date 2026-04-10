-- Emergency Hotline System Database
-- Import this into XAMPP's phpMyAdmin

CREATE DATABASE IF NOT EXISTS `emergency_hotline` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `emergency_hotline`;

-- Admins table (for login/signup)
CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Emergencies table (for storing emergency reports)
CREATE TABLE IF NOT EXISTS `emergencies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `location` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `reported_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `resolved` tinyint(1) DEFAULT 0,
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `resolved` (`resolved`),
  KEY `reported_at` (`reported_at`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Sample admin account (username: admin, password: admin123)
INSERT INTO `admins` (`username`, `password`) VALUES 
('admin', '$2y$10$Z.zYMJ.b9SvIGk/nW3f3yOqKDW5FQf7LQlvVgXMCKMVwqJk7BKkCe');
