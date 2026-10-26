-- Tabelle per la feature "Pacchetti viaggi"
-- Import manuale su MySQL. Richiede tabelle `customers` e `works` gia' presenti.
-- Equivalente a 2026_10_26_000000_create_pacchetti_tables.php: NON eseguire anche la migration.

CREATE TABLE `pacchetti` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome` VARCHAR(255) NOT NULL,
    `categoria` VARCHAR(255) NOT NULL,
    `numero_viaggi` INT UNSIGNED NOT NULL,
    `prezzo` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `note` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customer_pacchetti` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `customer_id` BIGINT UNSIGNED NOT NULL,
    `pacchetto_id` BIGINT UNSIGNED NOT NULL,
    `viaggi_acquistati` INT UNSIGNED NOT NULL,
    `prezzo_pagato` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `data_acquisto` DATE NOT NULL,
    `note` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    CONSTRAINT `customer_pacchetti_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `customer_pacchetti_pacchetto_id_foreign` FOREIGN KEY (`pacchetto_id`) REFERENCES `pacchetti` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `works`
    ADD COLUMN `customer_pacchetto_id` BIGINT UNSIGNED NULL AFTER `appaltatore_id`,
    ADD CONSTRAINT `works_customer_pacchetto_id_foreign` FOREIGN KEY (`customer_pacchetto_id`) REFERENCES `customer_pacchetti` (`id`) ON DELETE SET NULL;

-- Segna la migration come gia' eseguita, cosi' un futuro `php artisan migrate` non la ripete.
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_26_000000_create_pacchetti_tables', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
