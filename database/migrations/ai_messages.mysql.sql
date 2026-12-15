-- Storico conversazioni con Teppy. Import manuale su MySQL.
-- Equivalente a 2026_12_15_000000_create_ai_messages_table.php: dopo l'import registrare la migration in `migrations`.

CREATE TABLE `ai_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `conversation_id` char(36) NOT NULL,
  `kind` varchar(20) NOT NULL,
  `input` text NOT NULL,
  `reply` longtext,
  `tools` json DEFAULT NULL,
  `pending` json DEFAULT NULL,
  `error` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_messages_conversation_id_index` (`conversation_id`),
  KEY `ai_messages_user_id_foreign` (`user_id`),
  CONSTRAINT `ai_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_15_000000_create_ai_messages_table', 2);
