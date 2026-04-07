-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 04, 2026 at 07:44 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ikigai`
--

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `lease_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `due_date` date DEFAULT NULL,
  `status` enum('draft','sent','paid','overdue') DEFAULT 'draft'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leases`
--

CREATE TABLE `leases` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `office_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('pending','active','expired','terminated','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `termination_requested_at` timestamp NULL DEFAULT NULL,
  `termination_reason` text DEFAULT NULL,
  `termination_approved_by` int(11) DEFAULT NULL,
  `terminated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leases`
--

INSERT INTO `leases` (`id`, `user_id`, `office_id`, `start_date`, `end_date`, `status`, `created_at`, `termination_requested_at`, `termination_reason`, `termination_approved_by`, `terminated_at`) VALUES
(1, 2, 1, '2025-01-01', '2025-12-31', 'active', '2026-04-02 20:30:00', NULL, NULL, NULL, NULL),
(2, 4, 2, '2026-03-25', '2027-03-25', 'active', '2026-04-02 20:30:00', NULL, NULL, NULL, NULL),
(3, 5, 4, '2026-04-06', '2027-04-05', 'rejected', '2026-04-02 20:30:00', NULL, NULL, NULL, NULL),
(4, 5, 4, '2026-04-02', '2027-04-02', 'active', '2026-04-02 20:40:17', NULL, NULL, NULL, NULL),
(5, 6, 3, '2026-04-06', '2027-04-06', 'active', '2026-04-03 10:04:29', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lease_terminations`
--

CREATE TABLE `lease_terminations` (
  `id` int(11) NOT NULL,
  `lease_id` int(11) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `request_id`, `sender_id`, `message`, `is_read`, `created_at`) VALUES
(1, 7, 1, 'Hello, We shall met at selected date', 1, '2026-04-03 10:01:06');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('tour','maintenance','invoice','general') NOT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `offices`
--

CREATE TABLE `offices` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `price_monthly` decimal(10,2) NOT NULL,
  `sq_ft` int(11) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `status` enum('available','rented','maintenance') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `offices`
--

INSERT INTO `offices` (`id`, `title`, `description`, `location`, `price_monthly`, `sq_ft`, `capacity`, `image_url`, `status`, `created_at`) VALUES
(1, 'Minimalist Studio', 'A bright, open space perfect for freelancers. Includes high-speed fiber internet and access to the shared lounge.', 'Downtown District', 50000.00, 450, 2, 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=800&q=80', 'available', '2026-03-24 23:01:04'),
(2, 'Executive Corner Suite', 'Premium office with floor-to-ceiling windows. Includes private meeting room access and dedicated parking.', 'Financial Hub', 150000.00, 1200, 6, 'https://images.unsplash.com/photo-1497215728101-856f4ea42174?auto=format&fit=crop&w=800&q=80', 'rented', '2026-03-24 23:01:04'),
(3, 'Creative Loft', 'Industrial style space with exposed brick. Ideal for design agencies or startups looking for character.', 'Arts Quarter', 95000.00, 900, 4, 'https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&w=800&q=80', 'rented', '2026-03-24 23:01:04'),
(4, 'Tech Hub Pod', 'Small, soundproofed pod designed for focused coding or calls. Part of a larger collaborative ecosystem.', 'Innovation Park', 35000.00, 150, 1, 'https://images.unsplash.com/photo-1497215842964-222b430dc094?auto=format&fit=crop&w=800&q=80', 'rented', '2026-03-24 23:01:04'),
(5, 'Conference Center', 'Large open plan space suitable for team gatherings or events. Equipped with AV systems.', 'Downtown District', 200000.00, 2500, 20, 'https://images.unsplash.com/photo-1431540015161-0bf868a2d407?auto=format&fit=crop&w=800&q=80', 'rented', '2026-03-24 23:01:04'),
(9, 'Westlands Heights', 'Modern office with modern facilities', 'Westlands', 95000.00, 300, 9, '/ikigai/uploads/offices/office_1775322964_69d1475410bc1.jpg', 'available', '2026-04-04 17:16:04'),
(11, 'Westlands Modern Executive Office', 'A modern Grade A office space ideal for SMEs, startups, or consulting firms. The office features high-speed fiber internet, backup generator, ample natural lighting, secure access control, and shared meeting rooms. Tenants also enjoy access to a fully serviced kitchenette and lounge area. Parking is available for both tenants and visitors.', 'Westlands', 120000.00, 1200, 13, '/ikigai/uploads/offices/office_1775323477_69d1495556a20.jpg', 'available', '2026-04-04 17:24:37'),
(12, 'Upper Hill Corporate Office Space', 'Located in Nairobi’s financial hub, this office is suitable for corporate firms, NGOs, or financial institutions. The space offers partitioned offices, a boardroom, centralized air conditioning, and proximity to major banks and headquarters.\r\n\r\nFacilities:\r\n\r\nCentral air conditioning\r\nPartitioned workspaces\r\nBoardroom\r\nBackup power\r\nHigh-speed internet\r\nSecure parking\r\nAccess control system', 'Upper Hill', 150000.00, 2500, 13, '/ikigai/uploads/offices/office_1775323522_69d149826ee6e.jpg', 'available', '2026-04-04 17:25:22'),
(13, 'Kilimani Flexible Co-working Office', 'A flexible co-working space perfect for freelancers, startups, and remote teams. Offers plug-and-play desks, shared meeting rooms, and a vibrant working environment. Rent includes utilities and cleaning services.\r\n\r\nFacilities:\r\n\r\nFully furnished workstations\r\nHigh-speed Wi-Fi\r\nMeeting rooms\r\nShared kitchen\r\nCleaning services\r\nLounge & breakout areas\r\nPrinting services', 'Kilimani', 100000.00, 800, 5, '/ikigai/uploads/offices/office_1775323573_69d149b58b242.jpg', 'available', '2026-04-04 17:26:13'),
(14, 'CBD Affordable Office Space', 'Budget-friendly office located in the central business district, ideal for small businesses and agencies. Easily accessible via public transport with high foot traffic, making it suitable for client-facing businesses.\r\n\r\nFacilities:\r\n\r\n24/7 access\r\nShared washrooms\r\nReliable electricity\r\nSecurity services\r\nInternet-ready infrastructure', 'Nairobi CBD', 50000.00, 600, 9, '/ikigai/uploads/offices/office_1775323624_69d149e8d7bc9.jpg', 'available', '2026-04-04 17:27:04'),
(15, 'Karen Quiet Executive Office', 'A premium office space in a quiet, green environment ideal for consultancies, NGOs, or boutique firms. The office includes private workspaces, landscaped surroundings, and a relaxed atmosphere away from city noise.\r\n\r\nFacilities:\r\n\r\nPrivate offices\r\nLandscaped gardens\r\nBackup generator\r\nSecure gated access\r\nParking space\r\nHigh-speed internet', 'Karen', 200000.00, 1800, 8, '/ikigai/uploads/offices/office_1775323668_69d14a145a644.jpg', 'available', '2026-04-04 17:27:48'),
(16, 'Industrial Area Commercial Office', 'Ideal for logistics, manufacturing support offices, or distribution companies. Located near warehouses and major transport routes, this office provides functional workspace with easy access for operations.\r\n\r\nFacilities:\r\n\r\nLarge open-plan office\r\nLoading zone access\r\nParking for trucks and vehicles\r\n3-phase power\r\nSecurity services', 'Industrial Area', 100000.00, 3000, 13, '/ikigai/uploads/offices/office_1775323722_69d14a4a3079d.jpg', 'available', '2026-04-04 17:28:42'),
(17, 'Riverside Drive Premium Office', 'High-end office in a prestigious area, suitable for international firms.\r\n\r\nFacilities:\r\n\r\nModern finishes\r\nBackup power\r\nMeeting rooms\r\nSecurity & CCTV\r\nParking', 'Riverside Drive', 286000.00, 2200, 12, '/ikigai/uploads/offices/office_1775323920_69d14b10f24da.jpg', 'available', '2026-04-04 17:32:00'),
(18, 'Lavington Boutique Office', 'Low-density office perfect for small teams seeking privacy.\r\n\r\nFacilities:\r\n\r\nPrivate entrance\r\nParking\r\nSecurity\r\nQuiet environment', 'Lavington', 81000.00, 900, 12, '/ikigai/uploads/offices/office_1775323974_69d14b46014f3.jpg', 'available', '2026-04-04 17:32:54'),
(19, 'Gigiri Diplomatic Office Space', 'Premium office near embassies and UN offices.\r\n\r\nFacilities:\r\n\r\nHigh security\r\nBackup generator\r\nParking\r\nQuiet environment', 'Gigiri', 195000.00, 1500, 11, '/ikigai/uploads/offices/office_1775324073_69d14ba9159e4.jpg', 'available', '2026-04-04 17:34:33');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `lease_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `status` enum('paid','pending','failed') DEFAULT 'pending',
  `transaction_ref` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `lease_id`, `amount`, `payment_date`, `status`, `transaction_ref`, `created_at`) VALUES
(4, 1, 1200.00, '2025-01-01', 'paid', 'TXN-69C3BC201A5088521', '2026-04-02 20:56:42'),
(5, 2, 150000.00, '2026-04-02', 'paid', 'TXN-69C3FD2102462', '2026-04-02 20:56:42'),
(6, 4, 35000.00, '2026-04-02', 'paid', 'TXN-69CED84B460D08524', '2026-04-02 20:57:01'),
(7, 5, 95000.00, '2026-04-06', 'paid', 'TXN-69CF910A49B712641', '2026-04-03 10:05:12'),
(8, 5, 95000.00, '2026-04-03', 'paid', 'TXN-69CF91ED13B81', '2026-04-03 10:09:49');

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `office_id` int(11) DEFAULT NULL,
  `type` enum('tour','maintenance') NOT NULL,
  `message` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `scheduled_date` datetime DEFAULT NULL,
  `lease_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `requests`
--

INSERT INTO `requests` (`id`, `user_id`, `office_id`, `type`, `message`, `status`, `created_at`, `scheduled_date`, `lease_id`) VALUES
(1, 2, 1, 'maintenance', 'Air conditioning not working properly', 'approved', '2026-03-25 10:46:33', NULL, NULL),
(2, 2, 1, 'maintenance', 'Light fixture needs replacement', 'approved', '2026-03-25 10:46:33', NULL, NULL),
(4, 4, 2, 'maintenance', 'There is a water leak problem in one of the bathrooms. Please send a technician to fix', 'approved', '2026-03-25 17:34:18', NULL, NULL),
(5, 2, 1, 'maintenance', 'There is a broken window', 'pending', '2026-03-25 18:03:06', NULL, NULL),
(6, 5, 1, 'tour', '', 'approved', '2026-04-02 19:21:37', NULL, NULL),
(7, 6, 1, 'tour', '', 'approved', '2026-04-03 09:57:40', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','tenant') DEFAULT 'tenant',
  `phone` varchar(20) DEFAULT NULL,
  `company` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `phone`, `company`, `created_at`) VALUES
(1, 'System Admin', 'admin@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, NULL, '2026-03-24 23:01:03'),
(2, 'John Tenant', 'tenant@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tenant', NULL, NULL, '2026-03-25 10:39:10'),
(4, 'Michael Joseph', 'jose@gmail.com', '$2y$10$zUG1P9z2xzSn2l9CoW.Y1./8IQYubz7xnsFYJ/TRZwaWnCqJ7uqlO', 'tenant', '+254712345678', NULL, '2026-03-25 15:18:42'),
(5, 'Faith Njeri', 'njeri@gmail.com', '$2y$10$u5vtC0O.3S34PofHUypAG.yZA8z2nzE4R2VF7OBlN5f48Bi0jh5NG', 'tenant', '0712345679', NULL, '2026-04-02 19:15:46'),
(6, 'Njeri Njeri', 'faith@gmail.com', '$2y$10$5LjzgJbf5.h5pDN7mA3zf.d9LTRvmkjme/Uxywn2sTVUGfk51O9b2', 'tenant', '+254712259222', 'Africa\'s Talking', '2026-04-03 09:56:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lease_id` (`lease_id`);

--
-- Indexes for table `leases`
--
ALTER TABLE `leases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `office_id` (`office_id`);

--
-- Indexes for table `lease_terminations`
--
ALTER TABLE `lease_terminations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lease_id` (`lease_id`),
  ADD KEY `requested_by` (`requested_by`),
  ADD KEY `processed_by` (`processed_by`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `offices`
--
ALTER TABLE `offices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lease_id` (`lease_id`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_requests_lease` (`lease_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leases`
--
ALTER TABLE `leases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `lease_terminations`
--
ALTER TABLE `lease_terminations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `offices`
--
ALTER TABLE `offices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leases`
--
ALTER TABLE `leases`
  ADD CONSTRAINT `leases_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leases_ibfk_2` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lease_terminations`
--
ALTER TABLE `lease_terminations`
  ADD CONSTRAINT `lease_terminations_ibfk_1` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lease_terminations_ibfk_2` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lease_terminations_ibfk_3` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `fk_requests_lease` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
