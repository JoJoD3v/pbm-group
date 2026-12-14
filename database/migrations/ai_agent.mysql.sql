-- Tabelle per la feature "Agente IA"
-- Import manuale su MySQL. Equivalente a 2026_12_10_000000_create_ai_actions_table.php: NON eseguire anche la migration.

CREATE TABLE `ai_actions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `tool` varchar(255) NOT NULL,
  `input` json NOT NULL,
  `before` json DEFAULT NULL,
  `after` json DEFAULT NULL,
  `success` tinyint(1) NOT NULL,
  `error` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_actions_user_id_foreign` (`user_id`),
  CONSTRAINT `ai_actions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Utente in sola lettura per le query dell'agente: SELECT solo sulle tabelle di dominio
-- (escluse users, sessions, password_reset_tokens). Sostituire NOME_DB e password, togliere i commenti ed eseguire.
-- Poi nel .env: AI_AGENT_DB_CONNECTION=mysql_readonly, DB_READONLY_USERNAME=pbm_agent_ro, DB_READONLY_PASSWORD=...
-- CREATE USER 'pbm_agent_ro'@'localhost' IDENTIFIED BY 'CAMBIAMI';
-- GRANT SELECT ON `NOME_DB`.`materials` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`deposits` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`works` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`workers` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`vehicles` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`customers` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`warehouses` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`credit_cards` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`services` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`appaltatori` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`pezzi_bordero` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`bordero` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`bordero_pezzi` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`work_servizi` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`worker_mansioni` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`deposit_material` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`work_worker` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`vehicle_worker` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`credit_card_worker` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`cash_movements` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`ricevute` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`vehicle_assignment_logs` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`credit_card_recharges` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`chiusure_giorno` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`chiusura_giorno_righe` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`pacchetti` TO 'pbm_agent_ro'@'localhost';
-- GRANT SELECT ON `NOME_DB`.`customer_pacchetti` TO 'pbm_agent_ro'@'localhost';
