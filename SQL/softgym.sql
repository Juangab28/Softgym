-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 05-12-2025 a las 09:49:45
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `softgym`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alerts`
--

CREATE TABLE `alerts` (
  `id` int(11) NOT NULL,
  `type` enum('membership_expiry','payment_due','low_stock','birthday','other') NOT NULL,
  `description` text NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `days_before` int(11) DEFAULT NULL,
  `is_sent` tinyint(1) DEFAULT 0,
  `sent_at` datetime DEFAULT NULL,
  `status` enum('pending','sent','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(50) NOT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_values` text DEFAULT NULL,
  `new_values` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `check_ins`
--

CREATE TABLE `check_ins` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `check_in_time` datetime DEFAULT current_timestamp(),
  `check_out_time` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `check_ins`
--

INSERT INTO `check_ins` (`id`, `member_id`, `check_in_time`, `check_out_time`, `notes`, `recorded_by`, `created_at`) VALUES
(1, 1, '2025-12-05 00:35:37', NULL, NULL, 1, '2025-12-05 07:35:37'),
(2, 2, '2025-12-05 01:35:37', NULL, NULL, 1, '2025-12-05 07:35:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `trainer_id` int(11) DEFAULT NULL,
  `max_capacity` int(11) DEFAULT 20,
  `duration_minutes` int(11) DEFAULT 60,
  `color` varchar(7) DEFAULT '#172743',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `classes`
--

INSERT INTO `classes` (`id`, `name`, `description`, `trainer_id`, `max_capacity`, `duration_minutes`, `color`, `status`, `created_at`) VALUES
(1, 'CrossFit', 'Entrenamiento de alta intensidad', 2, 15, 60, '#FF6B6B', 'active', '2025-12-03 08:22:12'),
(2, 'Yoga', 'Clase de yoga para todos los niveles', 2, 20, 60, '#4ECDC4', 'active', '2025-12-03 08:22:12'),
(3, 'Spinning', 'Entrenamiento cardiovascular en bicicleta', 2, 18, 45, '#45B7D1', 'active', '2025-12-03 08:22:12'),
(4, 'Zumba', 'Baile y cardio divertido', 2, 25, 60, '#96CEB4', 'active', '2025-12-03 08:22:12'),
(5, 'Pesas Guiadas', 'Entrenamiento con pesas supervisado', 2, 12, 60, '#FECA57', 'active', '2025-12-03 08:22:12');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `class_registrations`
--

CREATE TABLE `class_registrations` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `class_schedule_id` int(11) NOT NULL,
  `registration_date` date NOT NULL,
  `status` enum('registered','attended','absent','cancelled') DEFAULT 'registered',
  `check_in_time` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `class_schedule`
--

CREATE TABLE `class_schedule` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room` varchar(50) DEFAULT NULL,
  `status` enum('active','cancelled') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `class_schedule`
--

INSERT INTO `class_schedule` (`id`, `class_id`, `day_of_week`, `start_time`, `end_time`, `room`, `status`, `created_at`) VALUES
(1, 1, 'monday', '07:00:00', '08:00:00', 'Sala 1', 'active', '2025-12-03 08:22:12'),
(2, 1, 'wednesday', '07:00:00', '08:00:00', 'Sala 1', 'active', '2025-12-03 08:22:12'),
(3, 1, 'friday', '07:00:00', '08:00:00', 'Sala 1', 'active', '2025-12-03 08:22:12'),
(4, 2, 'tuesday', '09:00:00', '10:00:00', 'Sala 2', 'active', '2025-12-03 08:22:12'),
(5, 2, 'thursday', '09:00:00', '10:00:00', 'Sala 2', 'active', '2025-12-03 08:22:12'),
(6, 3, 'monday', '18:00:00', '18:45:00', 'Sala Spinning', 'active', '2025-12-03 08:22:12'),
(7, 3, 'wednesday', '18:00:00', '18:45:00', 'Sala Spinning', 'active', '2025-12-03 08:22:12'),
(8, 3, 'friday', '18:00:00', '18:45:00', 'Sala Spinning', 'active', '2025-12-03 08:22:12'),
(9, 4, 'saturday', '10:00:00', '11:00:00', 'Sala 3', 'active', '2025-12-03 08:22:12'),
(10, 5, 'monday', '19:00:00', '20:00:00', 'Área Pesas', 'active', '2025-12-03 08:22:12');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `goals`
--

CREATE TABLE `goals` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `goal_type` enum('weight_loss','muscle_gain','endurance','flexibility','other') NOT NULL,
  `target_value` decimal(10,2) DEFAULT NULL,
  `current_value` decimal(10,2) DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status` enum('in_progress','achieved','cancelled') DEFAULT 'in_progress',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` enum('equipment','supplement','clothing','other') DEFAULT 'equipment',
  `quantity` int(11) NOT NULL DEFAULT 0,
  `min_quantity` int(11) DEFAULT 5,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `last_restock_date` date DEFAULT NULL,
  `status` enum('available','low_stock','out_of_stock') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `inventory`
--

INSERT INTO `inventory` (`id`, `item_name`, `category`, `quantity`, `min_quantity`, `unit_price`, `supplier`, `supplier_id`, `location`, `notes`, `last_restock_date`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Mancuernas 10kg', 'equipment', 20, 5, 25.00, NULL, 1, NULL, NULL, NULL, 'available', '2025-12-03 08:22:12', '2025-12-05 07:35:37'),
(2, 'Barras Olímpicas', 'equipment', 10, 2, 150.00, NULL, 1, NULL, NULL, NULL, 'available', '2025-12-03 08:22:12', '2025-12-05 07:35:37'),
(3, 'Proteína Whey', 'supplement', 50, 10, 45.00, NULL, 2, NULL, NULL, NULL, 'available', '2025-12-03 08:22:12', '2025-12-05 07:35:37'),
(4, 'Toallas', 'clothing', 100, 20, 5.00, NULL, 3, NULL, NULL, NULL, 'available', '2025-12-03 08:22:12', '2025-12-05 07:35:37'),
(5, 'Botellas Agua', 'other', 200, 50, 1.00, NULL, 3, NULL, NULL, NULL, 'available', '2025-12-03 08:22:12', '2025-12-05 07:35:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inventory_movements`
--

CREATE TABLE `inventory_movements` (
  `id` int(11) NOT NULL,
  `inventory_id` int(11) NOT NULL,
  `movement_type` enum('in','out','adjust','transfer','damage','other') NOT NULL,
  `quantity` int(11) NOT NULL,
  `previous_quantity` int(11) DEFAULT NULL,
  `new_quantity` int(11) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `member_code` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `birth_date` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT 'male',
  `address` text DEFAULT NULL,
  `emergency_contact` varchar(100) DEFAULT NULL,
  `emergency_phone` varchar(20) DEFAULT NULL,
  `join_date` date NOT NULL,
  `status` enum('active','inactive','frozen','cancelled') DEFAULT 'active',
  `profile_image` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `members`
--

INSERT INTO `members` (`id`, `member_code`, `first_name`, `last_name`, `email`, `phone`, `birth_date`, `gender`, `address`, `emergency_contact`, `emergency_phone`, `join_date`, `status`, `profile_image`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'MEM001', 'Juan', 'Pérez', 'juan@email.com', '987123456', '1990-05-15', 'male', NULL, NULL, NULL, '2024-01-15', 'active', NULL, NULL, NULL, '2025-12-03 08:22:12', '2025-12-03 08:22:12'),
(2, 'MEM002', 'María', 'García', 'maria@email.com', '987123457', '1992-08-22', 'female', NULL, NULL, NULL, '2024-01-20', 'active', NULL, NULL, NULL, '2025-12-03 08:22:12', '2025-12-03 08:22:12'),
(3, 'MEM003', 'Carlos', 'López', 'carlos@email.com', '987123458', '1988-03-10', 'male', NULL, NULL, NULL, '2024-02-01', 'active', NULL, NULL, NULL, '2025-12-03 08:22:12', '2025-12-03 08:22:12');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `memberships`
--

CREATE TABLE `memberships` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `membership_type_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `payment_status` enum('paid','pending','overdue') DEFAULT 'paid',
  `status` enum('active','expired','cancelled') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `memberships`
--

INSERT INTO `memberships` (`id`, `member_id`, `membership_type_id`, `start_date`, `end_date`, `price`, `payment_status`, `status`, `created_at`) VALUES
(1, 1, 1, '2025-11-01', '2025-11-30', 150.00, 'paid', 'active', '2025-12-05 07:35:37'),
(2, 2, 2, '2025-10-15', '2026-01-13', 400.00, 'paid', 'active', '2025-12-05 07:35:37'),
(3, 3, 3, '2025-09-01', '2026-08-31', 1200.00, 'paid', 'active', '2025-12-05 07:35:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `membership_types`
--

CREATE TABLE `membership_types` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `duration_days` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `features` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `membership_types`
--

INSERT INTO `membership_types` (`id`, `name`, `description`, `duration_days`, `price`, `features`, `status`, `created_at`) VALUES
(1, 'Mensual', 'Acceso ilimitado por 1 mes', 30, 150.00, '[\"Acceso 24/7\", \"Clases grupales\", \"Lockers\", \"Estacionamiento\"]', 'active', '2025-12-03 08:22:12'),
(2, 'Trimestral', 'Acceso por 3 meses con descuento', 90, 400.00, '[\"Acceso 24/7\", \"Clases grupales\", \"Lockers\", \"Estacionamiento\", \"1 Entrenamiento personalizado\"]', 'active', '2025-12-03 08:22:12'),
(3, 'Anual', 'Membresía anual con máximo beneficio', 365, 1200.00, '[\"Acceso 24/7\", \"Clases grupales ilimitadas\", \"Lockers VIP\", \"Estacionamiento\", \"4 Entrenamientos personalizados\", \"Evaluación física trimestral\"]', 'active', '2025-12-03 08:22:12');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `member_notes`
--

CREATE TABLE `member_notes` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `note` text NOT NULL,
  `note_type` enum('general','medical','payment','attendance','other') DEFAULT 'general',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `member_progress`
--

CREATE TABLE `member_progress` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL,
  `body_fat_percentage` decimal(5,2) DEFAULT NULL,
  `muscle_mass` decimal(5,2) DEFAULT NULL,
  `measurements` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `progress_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','warning','success','danger') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `link` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `membership_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` enum('cash','card','transfer','other') DEFAULT 'cash',
  `payment_method_id` int(11) DEFAULT NULL,
  `transaction_code` varchar(50) DEFAULT NULL,
  `receipt_number` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `payments`
--

INSERT INTO `payments` (`id`, `membership_id`, `amount`, `payment_date`, `payment_method`, `payment_method_id`, `transaction_code`, `receipt_number`, `notes`, `created_by`, `created_at`) VALUES
(1, 1, 150.00, '2025-11-01', 'card', 2, 'TXN001', 'REC001', NULL, 1, '2025-12-05 07:35:37'),
(2, 2, 400.00, '2025-10-15', 'transfer', NULL, 'TXN002', 'REC002', NULL, 1, '2025-12-05 07:35:37'),
(3, 3, 1200.00, '2025-09-01', 'cash', 1, 'TXN003', 'REC003', NULL, 1, '2025-12-05 07:35:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `requires_verification` tinyint(1) DEFAULT 0,
  `order_index` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `name`, `description`, `is_active`, `requires_verification`, `order_index`, `created_at`) VALUES
(1, 'Efectivo', 'Pago en efectivo', 1, 0, 1, '2025-12-05 08:33:35'),
(2, 'Tarjeta de Crédito', 'Pago con tarjeta de crédito', 1, 0, 2, '2025-12-05 08:33:35'),
(3, 'Tarjeta de Débito', 'Pago con tarjeta de débito', 1, 0, 3, '2025-12-05 08:33:35'),
(4, 'Transferencia Bancaria', 'Transferencia bancaria', 1, 1, 4, '2025-12-05 08:33:35'),
(5, 'Yape/Plin', 'Pago con billetera digital', 1, 0, 5, '2025-12-05 08:33:35');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category` enum('general','business','notifications','security','backup') DEFAULT 'general',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `settings`
--

INSERT INTO `settings` (`id`, `key`, `value`, `description`, `category`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'Titanium Fitness', 'Nombre del gimnasio', 'general', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(2, 'site_email', 'info@titaniumfitness.com', 'Email del sistema', 'general', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(3, 'site_phone', '+51 987 654 321', 'Teléfono del gimnasio', 'general', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(4, 'site_address', 'Av. Ejemplo 123, Cusco, Perú', 'Dirección del gimnasio', 'general', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(5, 'timezone', 'America/Lima', 'Zona horaria', 'general', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(6, 'currency', 'PEN', 'Moneda principal', 'general', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(7, 'date_format', 'd/m/Y', 'Formato de fecha', 'general', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(8, 'time_format', '24', 'Formato de hora (24 o 12)', 'general', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(9, 'items_per_page', '25', 'Items por página en listados', 'general', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(10, 'business_hours_start', '06:00', 'Hora de apertura', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(11, 'business_hours_end', '22:00', 'Hora de cierre', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(12, 'checkin_expiry_hours', '8', 'Horas máximas sin check-out', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(13, 'default_membership_duration', '30', 'Duración default membresía (días)', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(14, 'class_capacity_default', '20', 'Capacidad default de clases', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(15, 'tax_rate', '18', 'Tasa de impuesto (%)', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(16, 'invoice_prefix', 'FAC-', 'Prefijo para facturas', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(17, 'receipt_prefix', 'REC-', 'Prefijo para recibos', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(18, 'next_invoice_number', '1', 'Próximo número de factura', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(19, 'next_receipt_number', '1', 'Próximo número de recibo', 'business', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(20, 'email_membership_expiry', '1', 'Alertas por email: membresías por vencer', 'notifications', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(21, 'email_payment_due', '1', 'Alertas por email: pagos pendientes', 'notifications', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(22, 'email_low_stock', '1', 'Alertas por email: stock bajo', 'notifications', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(23, 'email_new_member', '1', 'Alertas por email: nuevos socios', 'notifications', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(24, 'smtp_host', 'smtp.gmail.com', 'Servidor SMTP', 'notifications', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(25, 'smtp_port', '587', 'Puerto SMTP', 'notifications', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(26, 'session_timeout', '30', 'Timeout de sesión (minutos)', 'security', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(27, 'max_login_attempts', '5', 'Máximo intentos de login', 'security', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(28, 'lockout_duration', '15', 'Duración de bloqueo (minutos)', 'security', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(29, 'password_min_length', '8', 'Longitud mínima contraseña', 'security', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(30, 'password_require_special', '1', 'Requerir carácter especial', 'security', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(31, 'password_require_number', '1', 'Requerir número', 'security', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(32, 'password_require_uppercase', '1', 'Requerir mayúscula', 'security', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(33, 'password_expiry_days', '90', 'Días para expiración contraseña', 'security', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(34, 'enable_2fa', '0', 'Habilitar autenticación de 2 factores', 'security', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(35, 'backup_frequency', 'weekly', 'Frecuencia de backups', 'backup', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(36, 'backup_retention', '30', 'Días de retención de backups', 'backup', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(37, 'backup_location', '../backups/', 'Ubicación de backups', 'backup', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(38, 'cleanup_logs_days', '90', 'Días para limpiar logs', 'backup', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(39, 'cleanup_notifications_days', '30', 'Días para limpiar notificaciones', 'backup', '2025-12-05 08:33:35', '2025-12-05 08:33:35'),
(40, 'cleanup_sessions_days', '7', 'Días para limpiar sesiones', 'backup', '2025-12-05 08:33:35', '2025-12-05 08:33:35');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `ruc` varchar(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `email`, `phone`, `address`, `ruc`, `notes`, `status`, `created_at`) VALUES
(1, 'Fitness Equipment SAC', 'Carlos Mendoza', 'ventas@fitnessequipment.com', '987654100', NULL, '20123456789', NULL, 'active', '2025-12-05 07:35:37'),
(2, 'Suplementos Perú', 'Ana Torres', 'info@suplementosperu.com', '987654200', NULL, '20234567890', NULL, 'active', '2025-12-05 07:35:37'),
(3, 'Textiles Deportivos', 'Luis Ramirez', 'textiles@deportes.com', '987654300', NULL, '20345678901', NULL, 'active', '2025-12-05 07:35:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `level` enum('info','warning','error','debug') DEFAULT 'info',
  `message` text NOT NULL,
  `context` text DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `trainers`
--

CREATE TABLE `trainers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `specialty` varchar(100) DEFAULT NULL,
  `experience_years` int(11) DEFAULT NULL,
  `hourly_rate` decimal(10,2) DEFAULT NULL,
  `certifications` text DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `schedule_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `trainers`
--

INSERT INTO `trainers` (`id`, `user_id`, `specialty`, `experience_years`, `hourly_rate`, `certifications`, `bio`, `schedule_notes`, `created_at`, `updated_at`) VALUES
(1, 2, 'CrossFit y Pesas', 5, 50.00, NULL, NULL, NULL, '2025-12-05 08:33:35', '2025-12-05 08:33:35');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','trainer','receptionist') DEFAULT 'receptionist',
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `phone`, `role`, `status`, `profile_image`, `created_at`, `last_login`, `updated_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@titaniumfitness.com', 'Administrador Principal', '987654321', 'admin', 'active', NULL, '2025-12-03 08:22:12', NULL, '2025-12-03 08:22:12'),
(2, 'entrenador', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'entrenador@titaniumfitness.com', 'Carlos Rodríguez', '987654322', 'trainer', 'active', NULL, '2025-12-03 08:22:12', NULL, '2025-12-03 08:22:12'),
(3, 'recepcion', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recepcion@titaniumfitness.com', 'Ana López', '987654323', 'receptionist', 'active', NULL, '2025-12-03 08:22:12', NULL, '2025-12-03 08:22:12'),
(4, 'alessandro', '$2y$10$ny/xf7RiY94BcQnzmF8g6OEW3fd5EDdAK3tY0NbmO04zQGUAfSjPW', 'prueba@uandina.edu.pe', 'Alessandro', '5164152265', 'admin', 'active', NULL, '2025-12-03 08:49:51', NULL, '2025-12-03 08:49:51');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `alerts`
--
ALTER TABLE `alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indices de la tabla `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indices de la tabla `check_ins`
--
ALTER TABLE `check_ins`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `idx_check_ins_date` (`check_in_time`);

--
-- Indices de la tabla `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `trainer_id` (`trainer_id`);

--
-- Indices de la tabla `class_registrations`
--
ALTER TABLE `class_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_registration` (`member_id`,`class_schedule_id`,`registration_date`),
  ADD KEY `class_schedule_id` (`class_schedule_id`),
  ADD KEY `idx_class_registrations_date` (`registration_date`);

--
-- Indices de la tabla `class_schedule`
--
ALTER TABLE `class_schedule`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indices de la tabla `goals`
--
ALTER TABLE `goals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indices de la tabla `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_inventory_supplier` (`supplier_id`);

--
-- Indices de la tabla `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `inventory_id` (`inventory_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_movement_date` (`created_at`);

--
-- Indices de la tabla `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `member_code` (`member_code`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_members_status` (`status`);

--
-- Indices de la tabla `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `membership_type_id` (`membership_type_id`),
  ADD KEY `idx_memberships_end_date` (`end_date`);

--
-- Indices de la tabla `membership_types`
--
ALTER TABLE `membership_types`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `member_notes`
--
ALTER TABLE `member_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `member_progress`
--
ALTER TABLE `member_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indices de la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indices de la tabla `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `membership_id` (`membership_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_payments_payment_date` (`payment_date`),
  ADD KEY `fk_payments_payment_method` (`payment_method_id`);

--
-- Indices de la tabla `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `key` (`key`);

--
-- Indices de la tabla `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_log_level` (`level`),
  ADD KEY `idx_log_date` (`created_at`);

--
-- Indices de la tabla `trainers`
--
ALTER TABLE `trainers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `alerts`
--
ALTER TABLE `alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `check_ins`
--
ALTER TABLE `check_ins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `class_registrations`
--
ALTER TABLE `class_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `class_schedule`
--
ALTER TABLE `class_schedule`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `goals`
--
ALTER TABLE `goals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `inventory_movements`
--
ALTER TABLE `inventory_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `memberships`
--
ALTER TABLE `memberships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `membership_types`
--
ALTER TABLE `membership_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `member_notes`
--
ALTER TABLE `member_notes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `member_progress`
--
ALTER TABLE `member_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT de la tabla `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `trainers`
--
ALTER TABLE `trainers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `alerts`
--
ALTER TABLE `alerts`
  ADD CONSTRAINT `fk_alerts_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `check_ins`
--
ALTER TABLE `check_ins`
  ADD CONSTRAINT `check_ins_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `check_ins_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`trainer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `class_registrations`
--
ALTER TABLE `class_registrations`
  ADD CONSTRAINT `class_registrations_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_registrations_ibfk_2` FOREIGN KEY (`class_schedule_id`) REFERENCES `class_schedule` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `class_schedule`
--
ALTER TABLE `class_schedule`
  ADD CONSTRAINT `class_schedule_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `goals`
--
ALTER TABLE `goals`
  ADD CONSTRAINT `goals_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `inventory`
--
ALTER TABLE `inventory`
  ADD CONSTRAINT `fk_inventory_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `inventory_movements`
--
ALTER TABLE `inventory_movements`
  ADD CONSTRAINT `fk_inventory_movements_inventory` FOREIGN KEY (`inventory_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_inventory_movements_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `members`
--
ALTER TABLE `members`
  ADD CONSTRAINT `members_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `memberships`
--
ALTER TABLE `memberships`
  ADD CONSTRAINT `memberships_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `memberships_ibfk_2` FOREIGN KEY (`membership_type_id`) REFERENCES `membership_types` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `member_notes`
--
ALTER TABLE `member_notes`
  ADD CONSTRAINT `fk_member_notes_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_member_notes_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `member_progress`
--
ALTER TABLE `member_progress`
  ADD CONSTRAINT `member_progress_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `member_progress_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_payment_method` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `system_logs`
--
ALTER TABLE `system_logs`
  ADD CONSTRAINT `fk_system_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `trainers`
--
ALTER TABLE `trainers`
  ADD CONSTRAINT `fk_trainers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
