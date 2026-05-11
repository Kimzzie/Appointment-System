
CREATE TABLE `appointments` (
  `appointment_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `service` varchar(100) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



INSERT INTO `appointments` (`appointment_id`, `patient_id`, `service`, `appointment_date`, `appointment_time`, `status`, `created_at`) VALUES
(9, 1, 'General Cleaning', '2026-05-02', '08:00:00', 'confirmed', '2026-05-01 07:48:37'),
(10, 2, 'General Cleaning', '2026-05-02', '09:00:00', 'confirmed', '2026-05-01 08:12:44');


CREATE TABLE `patients` (
  `patient_id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `contact_number` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `patients` (`patient_id`, `first_name`, `last_name`, `email`, `password`, `contact_number`, `created_at`) VALUES
(1, 'yurs', 'lol', 'yurs@gmail.com', '$2y$10$RQz7uTffLOIWzzrb.EuqZeBrLz76wdyttIuh3DAGWiNCcjjMjmyg.', '0987654321', '2026-05-01 05:48:22'),
(2, 'zie', 'ziezie', 'zie@gmail.com', '$2y$10$0NkyqxqR5ucFzFDU8jAfF.6fu54VcY6R/GIQGSO2kYMDs9P5nRHta', '0953333356', '2026-05-01 06:55:26');




