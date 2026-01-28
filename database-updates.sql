-- =========================================
-- FITUR RATING DAN RIWAYAT BACA
-- =========================================

-- Tabel untuk rating buku
CREATE TABLE IF NOT EXISTS `book_ratings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `book_id` int NOT NULL,
  `rating` int NOT NULL CHECK (rating >= 1 AND rating <= 5),
  `review` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_book` (`user_id`, `book_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`book_id`) REFERENCES `books`(`id`) ON DELETE CASCADE,
  KEY `idx_book_rating` (`book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tabel untuk riwayat baca
CREATE TABLE IF NOT EXISTS `reading_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `book_id` int NOT NULL,
  `first_read_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `last_read_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `reading_count` int DEFAULT 1,
  `reading_time_minutes` int DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_book_history` (`user_id`, `book_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`book_id`) REFERENCES `books`(`id`) ON DELETE CASCADE,
  KEY `idx_user_history` (`user_id`),
  KEY `idx_last_read` (`last_read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tambahkan kolom average_rating ke tabel books jika belum ada
ALTER TABLE `books` ADD COLUMN IF NOT EXISTS `average_rating` decimal(3,2) DEFAULT 0.00;
ALTER TABLE `books` ADD COLUMN IF NOT EXISTS `rating_count` int DEFAULT 0;

-- Insert default values untuk existing books
UPDATE `books` SET `average_rating` = 0.00, `rating_count` = 0 WHERE `average_rating` IS NULL;
