-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th9 12, 2025 lúc 09:33 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `database_badminton`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `accessory`
--

CREATE TABLE `accessory` (
  `acc--
-- Các ràng buộc cho bảng `contact`
--
ALTER TABLE `contact`
  ADD CONSTRAINT `contact_account_fk` FOREIGN KEY (`account_id`) REFERENCES `account` (`account_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `contact_replied_by_fk` FOREIGN KEY (`replied_by`) REFERENCES `account` (`account_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `court`
--ory_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) DEFAULT 0,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `accessory`
--

INSERT INTO `accessory` (`accessory_id`, `name`, `price`, `stock_quantity`, `description`) VALUES
(1, 'Quả Cầu Lông Victor', 150000.00, 50, 'Hộp 10 quả, bền, phù hợp cho tập luyện và thi đấu'),
(2, 'Băng Quấn Cán Vợt', 20000.00, 100, 'Thấm hút mồ hôi tốt, chống trượt'),
(3, 'Túi Đựng Vợt', 300000.00, 20, 'Chống nước, 2 ngăn lớn, có ngăn đựng giày riêng'),
(4, 'Tất Cầu Lông', 40000.00, 80, 'Thoáng khí, co giãn, bảo vệ chân');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `account`
--

CREATE TABLE `account` (
  `account_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` text NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role_id` int(11) NOT NULL,
  `status` tinyint(4) DEFAULT 1,
  `user_image` varchar(255) DEFAULT 'user_default.png',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `account`
--

INSERT INTO `account` (`account_id`, `username`, `password`, `email`, `phone`, `role_id`, `status`, `user_image`, `created_at`) VALUES
(1, 'admin_user', 'admin_hashed_password', 'admin@example.com', '0123456789', 1, 1, 'user_default.png', '2025-06-11 10:34:43'),
(2, 'customer_user', 'customer_hashed_password', 'customer@example.com', '0987654321', 2, 1, 'user_default.png', '2025-06-11 10:34:43'),
(3, 'jane_doe', 'jane_hashed_password', 'jane@example.com', '0123123123', 2, 0, 'user_default.png', '2025-06-11 10:34:43'),
(4, 'test', '$2y$10$nKSirFzwUedI5kgSbu9bm.NeeRkXiZMlW6s3R9VZvxeSHcasdETxW', 'test1@gmail.com', '0376760356', 2, 1, 'user_4_1756009587.png', '2025-08-15 19:37:17'),
(5, 'admin', '$2y$10$3Dfw.8R0Dn/wOlZENHtOj.3UGmuoUEEEGPBcir2FPC0wEEzqNW3Tu', 'admin@hpbadminton.com', NULL, 1, 1, 'user_default.png', '2025-08-18 17:14:36'),
(6, 'user', '$2y$10$m.nKUO4HrdyGr6iT5kFyvO2.563grCkH1LSjF.J81pAIXCnwFR.k.', 'user@gmail.com', '', 2, 1, 'user_6_1757089501.png', '2025-08-24 19:07:29'),
(7, 'a', '$2y$10$uJeI2rSvnlkccllBWq6peeFzm9HKN0FWClw4IhsyVRof3lyVeYXVa', 'admin@badminton.com', '', 1, 1, 'user_7_1757661124.png', '2025-09-06 11:07:01'),
(8, 'haha', '$2y$10$.RTacqb1vjXzGNx.SyB3xeYx5RWk5yGgOx76T.zN.ISsII6vSU8X.', 'haha@gmail.com', '0972764716', 2, 1, 'user_8_1757407711.png', '2025-09-09 15:47:58'),
(9, 'hihi', '$2y$10$sNIZtbgqctvQgsHEmESdIuKFxbZZLrJ6AkMRAeYcUpVMSeuYD21Jy', 'hihi@gmail.com', '01643893120', 2, 1, 'user_default.png', '2025-09-10 11:00:56');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `booking`
--

CREATE TABLE `booking` (
  `booking_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `court_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','cancelled','completed') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payment_method` varchar(20) DEFAULT 'cod' COMMENT 'Phương thức thanh toán: cod, momo, vnpay',
  `payment_transaction_id` varchar(100) DEFAULT NULL COMMENT 'Mã giao dịch từ cổng thanh toán',
  `payment_bank_code` varchar(20) DEFAULT NULL COMMENT 'Mã ngân hàng thanh toán',
  `payment_date` datetime DEFAULT NULL COMMENT 'Ngày thanh toán',
  `confirmed_by` int(11) DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `cancelled_by` int(11) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `completed_by` int(11) DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng lưu thông tin đặt sân và thanh toán';

--
-- Đang đổ dữ liệu cho bảng `booking`
--

INSERT INTO `booking` (`booking_id`, `account_id`, `court_id`, `booking_date`, `start_time`, `end_time`, `total_price`, `status`, `created_at`, `updated_at`, `payment_method`, `payment_transaction_id`, `payment_bank_code`, `payment_date`, `confirmed_by`, `confirmed_at`, `cancelled_by`, `cancelled_at`, `completed_by`, `completed_at`) VALUES
(1, 2, 1, '2025-09-10', '09:00:00', '10:00:00', 60000.00, 'confirmed', '2025-09-09 10:00:00', '2025-09-09 10:30:00', 'cod', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2, 3, 2, '2025-09-11', '15:00:00', '16:00:00', 80000.00, 'completed', '2025-09-09 11:00:00', '2025-09-11 18:14:34', 'vnpay', '15162751', 'NCB', '2025-09-09 11:20:00', NULL, NULL, NULL, NULL, 7, '2025-09-11 13:14:34'),
(3, 4, 1, '2025-09-11', '06:00:00', '07:00:00', 60000.00, 'completed', '2025-09-09 12:00:00', '2025-09-10 08:00:00', 'cod', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 6, 3, '2025-09-12', '17:00:00', '18:00:00', 100000.00, 'confirmed', '2025-09-09 13:00:00', '2025-09-11 12:18:39', 'cod', NULL, NULL, NULL, 7, '2025-09-11 07:18:39', NULL, NULL, NULL, NULL),
(5, 8, 1, '2025-09-12', '14:00:00', '15:00:00', 100000.00, 'confirmed', '2025-09-09 14:00:00', '2025-09-11 12:18:46', 'vnpay', '15162857', 'NCB', '2025-09-09 14:30:00', 7, '2025-09-11 07:18:46', NULL, NULL, NULL, NULL),
(6, 2, 2, '2025-09-13', '10:00:00', '12:00:00', 80000.00, 'confirmed', '2025-09-10 09:00:00', '2025-09-10 09:30:00', 'cod', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(7, 9, 1, '2025-09-13', '20:00:00', '21:00:00', 100000.00, 'cancelled', '2025-09-10 10:00:00', '2025-09-10 12:00:00', 'cod', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 4, 3, '2025-09-14', '16:00:00', '17:00:00', 100000.00, 'completed', '2025-09-10 11:00:00', '2025-09-10 18:00:00', 'vnpay', '15163634', 'NCB', '2025-09-10 11:30:00', NULL, NULL, NULL, NULL, NULL, NULL),
(9, 6, 1, '2025-09-15', '07:00:00', '08:00:00', 60000.00, 'confirmed', '2025-09-10 14:00:00', '2025-09-10 14:15:00', 'vnpay', '15163665', 'NCB', '2025-09-10 14:45:00', NULL, NULL, NULL, NULL, NULL, NULL),
(10, 8, 2, '2025-09-16', '21:00:00', '22:00:00', 80000.00, 'confirmed', '2025-09-10 16:00:00', '2025-09-11 12:19:27', 'cod', NULL, NULL, NULL, 7, '2025-09-11 07:19:27', NULL, NULL, NULL, NULL),
(153, 7, 1, '2025-09-11', '14:00:00', '15:00:00', 100000.00, 'completed', '2025-09-10 22:35:49', '2025-09-11 18:15:07', 'vnpay', '15164324', 'NCB', '2025-09-10 22:37:43', NULL, NULL, NULL, NULL, 7, '2025-09-11 13:15:07'),
(154, 7, 1, '2025-09-13', '05:00:00', '06:00:00', 60000.00, 'cancelled', '2025-09-11 12:05:25', '2025-09-12 12:27:28', 'vnpay', '15164740', 'NCB', '2025-09-11 12:07:40', 7, '2025-09-11 07:15:39', 7, '2025-09-12 07:27:28', NULL, NULL),
(155, 7, 1, '2025-09-12', '15:00:00', '16:00:00', 100000.00, 'completed', '2025-09-12 14:17:53', '2025-09-12 14:20:15', 'vnpay', '15166029', 'NCB', '2025-09-12 14:20:27', 7, '2025-09-12 09:19:36', NULL, NULL, 7, '2025-09-12 09:20:15');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `contact`
--

CREATE TABLE `contact` (
  `contact_id` int(11) NOT NULL,
  `account_id` int(11) DEFAULT NULL COMMENT 'ID người dùng (NULL nếu là khách vãng lai)',
  `name` varchar(100) NOT NULL COMMENT 'Tên người gửi',
  `email` varchar(100) NOT NULL COMMENT 'Email người gửi',
  `phone` varchar(20) DEFAULT NULL COMMENT 'Số điện thoại',
  `subject` varchar(255) DEFAULT NULL COMMENT 'Tiêu đề tin nhắn',
  `message` text NOT NULL COMMENT 'Nội dung tin nhắn',
  `status` enum('new','read','replied','closed') DEFAULT 'new' COMMENT 'Trạng thái xử lý',
  `admin_reply` text DEFAULT NULL COMMENT 'Phản hồi từ admin',
  `replied_by` int(11) DEFAULT NULL COMMENT 'Admin phản hồi',
  `replied_at` datetime DEFAULT NULL COMMENT 'Thời gian phản hồi',
  `created_at` datetime DEFAULT current_timestamp() COMMENT 'Thời gian tạo',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Thời gian cập nhật'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Bảng lưu trữ tin nhắn liên hệ';

--
-- Đang đổ dữ liệu cho bảng `contact`
--

INSERT INTO `contact` (`contact_id`, `account_id`, `name`, `email`, `phone`, `subject`, `message`, `status`, `admin_reply`, `replied_by`, `replied_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'Nguyễn Văn A', 'customer@example.com', '0987654321', 'Hỏi về giá sân', 'Xin chào, tôi muốn hỏi về giá thuê sân vào cuối tuần. Có ưu đãi gì không ạ?', 'replied', 'Chào bạn! Giá sân cuối tuần từ 80.000-120.000 VNĐ/giờ tùy khung giờ. Hiện có ưu đãi giảm 10% cho khách hàng mới. Bạn có thể đặt sân trực tuyến để được hỗ trợ tốt nhất.', 5, '2025-09-10 14:30:00', '2025-09-09 10:15:00', '2025-09-10 14:30:00'),
(2, 4, 'Trần Thị B', 'test1@gmail.com', '0376760356', 'Đặt sân thường xuyên', 'Công ty tôi muốn đặt sân cố định mỗi tuần. Có chính sách ưu đãi cho đặt sân dài hạn không?', 'read', NULL, NULL, NULL, '2025-09-11 09:20:00', '2025-09-11 15:45:00'),
(3, NULL, 'Lê Văn C', 'levanc@gmail.com', '0912345678', 'Hỏi về dịch vụ', 'Sân có dịch vụ cho thuê vợt và giày không? Giá như thế nào?', 'new', NULL, NULL, NULL, '2025-09-12 16:30:00', '2025-09-12 16:30:00'),
(4, 6, 'Phạm Thị D', 'user@gmail.com', '0898765432', 'Góp ý cải thiện', 'Sân rất đẹp và sạch sẽ. Tuy nhiên, tôi nghĩ nên có thêm quạt trong khu vực chờ. Cảm ơn!', 'replied', 'Cảm ơn bạn đã góp ý! Chúng tôi sẽ xem xét lắp đặt thêm quạt trong khu vực chờ. Ý kiến của bạn rất quý giá với chúng tôi.', 5, '2025-09-12 17:45:00', '2025-09-12 14:20:00', '2025-09-12 17:45:00'),
(5, NULL, 'Hoàng Minh E', 'hoangminh@hotmail.com', '0765432109', 'Hỏi về giờ mở cửa', 'Sân mở cửa từ mấy giờ đến mấy giờ ạ? Có mở cửa vào chủ nhật không?', 'new', NULL, NULL, NULL, '2025-09-13 08:45:00', '2025-09-13 08:45:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `court`
--

CREATE TABLE `court` (
  `court_id` int(11) NOT NULL,
  `court_name` varchar(50) NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `status` enum('available','maintenance') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `court`
--

INSERT INTO `court` (`court_id`, `court_name`, `location`, `status`) VALUES
(1, 'Sân Cầu Lông 1', 'Khu A', 'available'),
(2, 'Sân Cầu Lông 2', 'Khu A', 'available'),
(3, 'Sân Cầu Lông 3', 'Khu B', 'available'),
(5, 'Sân Cầu Lông 14', 'Khu C', 'available');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `court_time_price`
--

CREATE TABLE `court_time_price` (
  `court_time_price_id` int(11) NOT NULL,
  `court_id` int(11) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `price_per_hour` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `court_time_price`
--

INSERT INTO `court_time_price` (`court_time_price_id`, `court_id`, `start_time`, `end_time`, `price_per_hour`) VALUES
(1, 1, '05:00:00', '10:00:00', 60000.00),
(2, 1, '14:00:00', '22:00:00', 100000.00),
(3, 2, '05:00:00', '14:00:00', 60000.00),
(4, 2, '14:00:00', '22:00:00', 80000.00),
(5, 3, '05:00:00', '14:00:00', 60000.00),
(6, 3, '14:00:00', '22:00:00', 100000.00),
(9, 1, '10:00:00', '14:00:00', 40000.00),
(10, 5, '05:00:00', '14:00:00', 60000.00),
(11, 5, '14:00:00', '22:00:00', 100000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `discount`
--

CREATE TABLE `discount` (
  `discount_id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `discount_percent` decimal(5,2) DEFAULT NULL,
  `discount_amount` decimal(10,2) DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `usage_limit` int(11) DEFAULT NULL,
  `used_count` int(11) DEFAULT 0,
  `status` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `discount`
--

INSERT INTO `discount` (`discount_id`, `code`, `discount_percent`, `discount_amount`, `start_date`, `end_date`, `usage_limit`, `used_count`, `status`) VALUES
(1, 'SUMMER2024', NULL, 20000.00, '2025-06-11 00:00:00', '2025-07-11 00:00:00', 100, 10, 1),
(2, 'WELCOME50', NULL, 50000.00, '2025-06-11 00:00:00', '2026-06-11 00:00:00', NULL, 5, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `feedback`
--

CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `feedback`
--

INSERT INTO `feedback` (`feedback_id`, `account_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(11, 2, 5, 'Cửa hàng tuyệt vời! Sân đẹp, dịch vụ tốt, giá cả hợp lý. Sẽ quay lại nhiều lần.', '2025-09-12 14:27:06', '2025-09-12 14:27:06'),
(12, 3, 4, 'Cơ sở vật chất rất tốt, sân sạch sẽ. Nhân viên thân thiện, trải nghiệm tốt.', '2025-09-12 14:27:06', '2025-09-12 14:27:06'),
(13, 4, 4, 'Sân chất lượng tốt, không gian thoáng mát. Tổng thể rất hài lòng.', '2025-09-12 14:27:06', '2025-09-12 14:27:06'),
(14, 6, 5, 'Cửa hàng xuất sắc! Mọi thứ đều hoàn hảo, chắc chắn sẽ giới thiệu bạn bè.', '2025-09-12 14:27:06', '2025-09-12 14:27:06'),
(15, 8, 3, 'Trung bình, không có gì đặc biệt. Cần cải thiện để có trải nghiệm tốt hơn.', '2025-09-12 14:27:06', '2025-09-12 14:27:06'),
(16, 7, 1, '', '2025-09-12 14:32:12', '2025-09-12 14:32:37');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `notification`
--

CREATE TABLE `notification` (
  `notification_id` int(11) NOT NULL,
  `account_id` int(11) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `notification`
--

INSERT INTO `notification` (`notification_id`, `account_id`, `title`, `content`, `image_path`, `is_read`, `created_at`) VALUES
(1, 2, 'Xác nhận đặt sân', 'Đơn đặt sân của bạn cho Sân Cầu Lông A đã được xác nhận.', NULL, 0, '2025-06-11 10:34:43'),
(2, 3, 'Ưu đãi mới', 'Đừng bỏ lỡ chương trình khuyến mãi tháng này!', NULL, 0, '2025-06-11 10:34:43'),
(3, NULL, 'Giải đấu sắp diễn ra', 'Giải cầu lông HP Badminton mở rộng sẽ diễn ra vào ngày 15/09/2025. Đây là giải đấu hàng năm với nhiều phần thưởng hấp dẫn dành cho các đội tham gia. Đăng ký ngay!', 'assets/images/banner.png', 0, '2025-09-01 10:00:00'),
(4, NULL, 'Lớp học cầu lông', 'Mở lớp dạy cầu lông cho người mới bắt đầu và nâng cao, lịch học: Thứ 2-4-6 từ 18h-20h. Có HLV chuyên nghiệp hướng dẫn cùng học phí ưu đãi cho các thành viên.', 'assets/images/banner.png', 0, '2025-09-02 14:30:00'),
(5, NULL, 'Lịch bảo trì sân', 'Sân số 3 và 4 sẽ được bảo trì từ ngày 10/09 đến 12/09/2025 để nâng cấp hệ thống chiếu sáng và thay mới mặt sân. Mong quý khách thông cảm vì sự bất tiện này.', 'assets/images/banner.png', 0, '2025-09-03 09:15:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order`
--

CREATE TABLE `order` (
  `order_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `order_date` datetime DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','paid','cancelled') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `order`
--

INSERT INTO `order` (`order_id`, `account_id`, `order_date`, `total_amount`, `status`) VALUES
(1, 2, '2025-06-11 10:34:43', 150000.00, 'paid'),
(2, 3, '2025-06-12 10:34:43', 40000.00, 'pending');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_detail`
--

CREATE TABLE `order_detail` (
  `order_detail_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `accessory_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `order_detail`
--

INSERT INTO `order_detail` (`order_detail_id`, `order_id`, `accessory_id`, `quantity`, `price`) VALUES
(1, 1, 1, 1, 150000.00),
(2, 2, 4, 1, 40000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(11) NOT NULL,
  `account_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','banking','momo','vnpay','zalopay') NOT NULL,
  `payment_time` datetime DEFAULT current_timestamp(),
  `status` enum('success','failed','pending') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `payment`
--

INSERT INTO `payment` (`payment_id`, `account_id`, `booking_id`, `order_id`, `amount`, `payment_method`, `payment_time`, `status`) VALUES
(1, 2, 1, NULL, 100000.00, 'cash', '2025-06-12 10:34:43', 'success'),
(2, 3, NULL, 1, 150000.00, 'banking', '2025-06-11 10:34:43', 'success'),
(3, 2, 2, NULL, 160000.00, 'momo', '2025-06-13 10:34:43', 'pending');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `promotion`
--

CREATE TABLE `promotion` (
  `promotion_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `discount_percent` decimal(5,2) DEFAULT NULL,
  `discount_amount` decimal(10,2) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `promotion`
--

INSERT INTO `promotion` (`promotion_id`, `title`, `description`, `start_date`, `end_date`, `discount_percent`, `discount_amount`, `status`) VALUES
(2, 'Ưu đãi thành viên mới', 'Giảm 50.000 VNĐ cho đơn đặt sân đầu tiên', '2025-06-11 00:00:00', '2026-06-11 00:00:00', NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `rental_booking`
--

CREATE TABLE `rental_booking` (
  `rental_booking_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `rental_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `rental_booking`
--

INSERT INTO `rental_booking` (`rental_booking_id`, `booking_id`, `rental_id`, `quantity`, `subtotal`) VALUES
(1, 1, 1, 1, 20000.00),
(2, 2, 2, 1, 30000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `rental_item`
--

CREATE TABLE `rental_item` (
  `rental_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `rental_price` decimal(10,2) NOT NULL,
  `item_type` enum('racket','shoes') NOT NULL,
  `status` enum('available','rented','maintenance') DEFAULT 'available',
  `stock_quantity` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `rental_item`
--

INSERT INTO `rental_item` (`rental_id`, `item_name`, `rental_price`, `item_type`, `status`, `stock_quantity`) VALUES
(1, 'Vợt Cầu Lông Yonex', 20000.00, 'racket', 'available', 10),
(2, 'Giày Cầu Lông Lining', 30000.00, 'shoes', 'available', 8);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `role`
--

CREATE TABLE `role` (
  `role_id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `role`
--

INSERT INTO `role` (`role_id`, `role_name`, `description`, `created_at`) VALUES
(1, 'admin', 'Administrator with full access', '2025-06-11 10:34:43'),
(2, 'customer', 'Regular customer with limited access', '2025-06-11 10:34:43'),
(3, 'staff', 'Staff with management permissions', '2025-09-06 10:00:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `session_data`
--

CREATE TABLE `session_data` (
  `session_id` varchar(255) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_data` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `session_data`
--

INSERT INTO `session_data` (`session_id`, `user_id`, `session_data`, `created_at`, `expires`) VALUES
('10vch5b8nn0538jbufr3m9osko', 8, '{\"user_id\":8,\"username\":\"haha\",\"role\":\"customer\",\"email\":\"haha@gmail.com\",\"user_image\":\"user_8_1757407711.png\",\"phone\":\"0972764716\",\"pending_payment\":{\"booking_id\":151,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-14\",\"start_time\":\"15:00\",\"end_time\":\"16:00\",\"total_price\":100000},\"session_token\":\"u2h7jgmvg9tbt2qaqculqdteii\",\"booking_errors\":[\"Giao d\\u1ecbch kh\\u00f4ng th\\u00e0nh c\\u00f4ng do \\\"Kh\\u00e1ch h\\u00e0ng h\\u1ee7y giao d\\u1ecbch\\\".\"]}', '2025-09-10 09:59:52', 1757584792),
('8j3brnrc8r5pi07od344tobt6a', 8, '{\"user_id\":8,\"username\":\"haha\",\"email\":\"haha@gmail.com\",\"role\":\"customer\",\"phone\":\"0972764716\",\"user_image\":\"user_8_1757407711.png\",\"pending_payment\":{\"booking_id\":152,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-11\",\"start_time\":\"14:00\",\"end_time\":\"15:00\",\"total_price\":100000},\"session_token\":\"92dks4c2luo48fcjv1l2jqd4rc\",\"booking_success\":{\"message\":\"Thanh to\\u00e1n VNPay th\\u00e0nh c\\u00f4ng!\",\"booking_id\":152,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-11\",\"start_time\":\"14:00\",\"end_time\":\"15:00\",\"total_price\":100000,\"payment_method\":\"vnpay\",\"transaction_id\":\"15164164\",\"bank_code\":\"NCB\",\"show_popup\":true}}', '2025-09-10 10:59:18', 1757588358),
('92dks4c2luo48fcjv1l2jqd4rc', 8, '{\"user_id\":8,\"username\":\"haha\",\"email\":\"haha@gmail.com\",\"role\":\"customer\",\"phone\":\"0972764716\",\"user_image\":\"user_8_1757407711.png\",\"pending_payment\":{\"booking_id\":152,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-11\",\"start_time\":\"14:00\",\"end_time\":\"15:00\",\"total_price\":100000},\"vnpay_pending\":{\"booking_id\":152,\"txn_ref\":\"152_1757501913\",\"amount\":100000,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-11\",\"start_time\":\"14:00\",\"end_time\":\"15:00\"},\"session_token\":\"92dks4c2luo48fcjv1l2jqd4rc\"}', '2025-09-10 10:58:33', 1757588313),
('d7u8p8b99pnv58a1j7r798suab', 7, '{\"user_id\":7,\"username\":\"a\",\"role\":\"admin\",\"email\":\"admin@badminton.com\",\"user_image\":\"user_default.png\",\"phone\":null,\"pending_payment\":{\"booking_id\":154,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-13\",\"start_time\":\"05:00\",\"end_time\":\"06:00\",\"total_price\":60000},\"vnpay_pending\":{\"booking_id\":154,\"txn_ref\":\"154_1757567125\",\"amount\":60000,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-13\",\"start_time\":\"05:00\",\"end_time\":\"06:00\"},\"session_token\":\"d7u8p8b99pnv58a1j7r798suab\"}', '2025-09-11 05:05:25', 1757653525),
('kom5omdfbajq3nvqar9g661p4v', 7, '{\"user_id\":7,\"username\":\"a\",\"role\":\"admin\",\"email\":\"admin@badminton.com\",\"user_image\":\"user_7_1757661124.png\",\"phone\":\"\",\"pending_payment\":{\"booking_id\":155,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng 1\",\"booking_date\":\"2025-09-12\",\"start_time\":\"15:00\",\"end_time\":\"16:00\",\"total_price\":100000},\"vnpay_pending\":{\"booking_id\":155,\"txn_ref\":\"155_1757661473\",\"amount\":100000,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng 1\",\"booking_date\":\"2025-09-12\",\"start_time\":\"15:00\",\"end_time\":\"16:00\"},\"session_token\":\"kom5omdfbajq3nvqar9g661p4v\"}', '2025-09-12 07:17:53', 1757747873),
('o8mpiliehael46rnh0h38oiob4', 7, '{\"user_id\":7,\"username\":\"a\",\"role\":\"admin\",\"email\":\"admin@badminton.com\",\"user_image\":\"user_7_1757661124.png\",\"phone\":\"\",\"pending_payment\":{\"booking_id\":155,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng 1\",\"booking_date\":\"2025-09-12\",\"start_time\":\"15:00\",\"end_time\":\"16:00\",\"total_price\":100000},\"session_token\":\"kom5omdfbajq3nvqar9g661p4v\",\"booking_success\":{\"message\":\"Thanh to\\u00e1n VNPay th\\u00e0nh c\\u00f4ng! \\u0110\\u1eb7t s\\u00e2n c\\u1ee7a b\\u1ea1n \\u0111ang ch\\u1edd admin x\\u00e1c nh\\u1eadn.\",\"booking_id\":155,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng 1\",\"booking_date\":\"2025-09-12\",\"start_time\":\"15:00\",\"end_time\":\"16:00\",\"total_price\":100000,\"payment_method\":\"vnpay\",\"transaction_id\":\"15166029\",\"bank_code\":\"NCB\",\"show_popup\":true,\"payment_status\":\"\\u0110\\u00e3 thanh to\\u00e1n - Ch\\u1edd x\\u00e1c nh\\u1eadn\"}}', '2025-09-12 07:19:07', 1757747947),
('q4tv1uenmhimkv7fbkl6ki21sr', 7, '{\"user_id\":7,\"username\":\"a\",\"role\":\"admin\",\"email\":\"admin@badminton.com\",\"user_image\":\"user_default.png\",\"phone\":null,\"pending_payment\":{\"booking_id\":154,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-13\",\"start_time\":\"05:00\",\"end_time\":\"06:00\",\"total_price\":60000},\"session_token\":\"d7u8p8b99pnv58a1j7r798suab\",\"booking_success\":{\"message\":\"Thanh to\\u00e1n VNPay th\\u00e0nh c\\u00f4ng! \\u0110\\u1eb7t s\\u00e2n c\\u1ee7a b\\u1ea1n \\u0111ang ch\\u1edd admin x\\u00e1c nh\\u1eadn.\",\"booking_id\":154,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-13\",\"start_time\":\"05:00\",\"end_time\":\"06:00\",\"total_price\":60000,\"payment_method\":\"vnpay\",\"transaction_id\":\"15164740\",\"bank_code\":\"NCB\",\"show_popup\":true,\"payment_status\":\"\\u0110\\u00e3 thanh to\\u00e1n - Ch\\u1edd x\\u00e1c nh\\u1eadn\"}}', '2025-09-11 05:06:27', 1757653587),
('t383eev63mg09g2df4ntl1aaob', 4, '{\"user_id\":4,\"username\":\"test\",\"role\":\"customer\",\"email\":\"test1@gmail.com\",\"user_image\":\"user_4_1756009587.png\",\"phone\":\"0376760356\",\"pending_payment\":{\"booking_id\":149,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-13\",\"start_time\":\"20:00\",\"end_time\":\"21:00\",\"total_price\":100000},\"session_token\":\"t383eev63mg09g2df4ntl1aaob\",\"booking_errors\":[\"Giao d\\u1ecbch kh\\u00f4ng th\\u00e0nh c\\u00f4ng do \\\"Kh\\u00e1ch h\\u00e0ng h\\u1ee7y giao d\\u1ecbch\\\".\"]}', '2025-09-10 09:53:25', 1757584405),
('u2h7jgmvg9tbt2qaqculqdteii', 8, '{\"user_id\":8,\"username\":\"haha\",\"role\":\"customer\",\"email\":\"haha@gmail.com\",\"user_image\":\"user_8_1757407711.png\",\"phone\":\"0972764716\",\"pending_payment\":{\"booking_id\":151,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-14\",\"start_time\":\"15:00\",\"end_time\":\"16:00\",\"total_price\":100000},\"vnpay_pending\":{\"booking_id\":151,\"txn_ref\":\"151_1757498339\",\"amount\":100000,\"court_name\":\"S\\u00e2n C\\u1ea7u L\\u00f4ng A\",\"booking_date\":\"2025-09-14\",\"start_time\":\"15:00\",\"end_time\":\"16:00\"},\"session_token\":\"u2h7jgmvg9tbt2qaqculqdteii\"}', '2025-09-10 09:58:59', 1757584739);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `accessory`
--
ALTER TABLE `accessory`
  ADD PRIMARY KEY (`accessory_id`);

--
-- Chỉ mục cho bảng `account`
--
ALTER TABLE `account`
  ADD PRIMARY KEY (`account_id`),
  ADD KEY `role_id` (`role_id`);

--
-- Chỉ mục cho bảng `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `court_id` (`court_id`),
  ADD KEY `idx_booking_payment_method` (`payment_method`),
  ADD KEY `idx_booking_payment_transaction` (`payment_transaction_id`),
  ADD KEY `idx_booking_status` (`status`),
  ADD KEY `booking_confirmed_by_fk` (`confirmed_by`),
  ADD KEY `booking_cancelled_by_fk` (`cancelled_by`),
  ADD KEY `booking_completed_by_fk` (`completed_by`);

--
-- Chỉ mục cho bảng `contact`
--
ALTER TABLE `contact`
  ADD PRIMARY KEY (`contact_id`),
  ADD KEY `idx_contact_account` (`account_id`),
  ADD KEY `idx_contact_status` (`status`),
  ADD KEY `idx_contact_created` (`created_at`),
  ADD KEY `idx_contact_email` (`email`),
  ADD KEY `contact_replied_by_fk` (`replied_by`);

--
-- Chỉ mục cho bảng `court`
--
ALTER TABLE `court`
  ADD PRIMARY KEY (`court_id`);

--
-- Chỉ mục cho bảng `court_time_price`
--
ALTER TABLE `court_time_price`
  ADD PRIMARY KEY (`court_time_price_id`),
  ADD KEY `court_id` (`court_id`);

--
-- Chỉ mục cho bảng `discount`
--
ALTER TABLE `discount`
  ADD PRIMARY KEY (`discount_id`);

--
-- Chỉ mục cho bảng `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `idx_feedback_created_at` (`created_at`);

--
-- Chỉ mục cho bảng `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `account_id` (`account_id`);

--
-- Chỉ mục cho bảng `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `account_id` (`account_id`);

--
-- Chỉ mục cho bảng `order_detail`
--
ALTER TABLE `order_detail`
  ADD PRIMARY KEY (`order_detail_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `accessory_id` (`accessory_id`);

--
-- Chỉ mục cho bảng `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Chỉ mục cho bảng `promotion`
--
ALTER TABLE `promotion`
  ADD PRIMARY KEY (`promotion_id`);

--
-- Chỉ mục cho bảng `rental_booking`
--
ALTER TABLE `rental_booking`
  ADD PRIMARY KEY (`rental_booking_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `rental_id` (`rental_id`);

--
-- Chỉ mục cho bảng `rental_item`
--
ALTER TABLE `rental_item`
  ADD PRIMARY KEY (`rental_id`);

--
-- Chỉ mục cho bảng `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`role_id`);

--
-- Chỉ mục cho bảng `session_data`
--
ALTER TABLE `session_data`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_expires` (`expires`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `accessory`
--
ALTER TABLE `accessory`
  MODIFY `accessory_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `account`
--
ALTER TABLE `account`
  MODIFY `account_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `booking`
--
ALTER TABLE `booking`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=156;

--
-- AUTO_INCREMENT cho bảng `contact`
--
ALTER TABLE `contact`
  MODIFY `contact_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `court`
--
ALTER TABLE `court`
  MODIFY `court_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `court_time_price`
--
ALTER TABLE `court_time_price`
  MODIFY `court_time_price_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT cho bảng `discount`
--
ALTER TABLE `discount`
  MODIFY `discount_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT cho bảng `notification`
--
ALTER TABLE `notification`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `order`
--
ALTER TABLE `order`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `order_detail`
--
ALTER TABLE `order_detail`
  MODIFY `order_detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `promotion`
--
ALTER TABLE `promotion`
  MODIFY `promotion_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `rental_booking`
--
ALTER TABLE `rental_booking`
  MODIFY `rental_booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `rental_item`
--
ALTER TABLE `rental_item`
  MODIFY `rental_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `role`
--
ALTER TABLE `role`
  MODIFY `role_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `account`
--
ALTER TABLE `account`
  ADD CONSTRAINT `account_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`);

--
-- Các ràng buộc cho bảng `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `booking_cancelled_by_fk` FOREIGN KEY (`cancelled_by`) REFERENCES `account` (`account_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `booking_completed_by_fk` FOREIGN KEY (`completed_by`) REFERENCES `account` (`account_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `booking_confirmed_by_fk` FOREIGN KEY (`confirmed_by`) REFERENCES `account` (`account_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `account` (`account_id`),
  ADD CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`court_id`) REFERENCES `court` (`court_id`);

--
-- Các ràng buộc cho bảng `court_time_price`
--
ALTER TABLE `court_time_price`
  ADD CONSTRAINT `court_time_price_ibfk_1` FOREIGN KEY (`court_id`) REFERENCES `court` (`court_id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `account` (`account_id`);

--
-- Các ràng buộc cho bảng `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `account` (`account_id`) ON DELETE SET NULL;

--
-- Các ràng buộc cho bảng `order`
--
ALTER TABLE `order`
  ADD CONSTRAINT `order_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `account` (`account_id`);

--
-- Các ràng buộc cho bảng `order_detail`
--
ALTER TABLE `order_detail`
  ADD CONSTRAINT `order_detail_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`),
  ADD CONSTRAINT `order_detail_ibfk_2` FOREIGN KEY (`accessory_id`) REFERENCES `accessory` (`accessory_id`);

--
-- Các ràng buộc cho bảng `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `account` (`account_id`),
  ADD CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`booking_id`),
  ADD CONSTRAINT `payment_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`);

--
-- Các ràng buộc cho bảng `rental_booking`
--
ALTER TABLE `rental_booking`
  ADD CONSTRAINT `rental_booking_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`booking_id`),
  ADD CONSTRAINT `rental_booking_ibfk_2` FOREIGN KEY (`rental_id`) REFERENCES `rental_item` (`rental_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
