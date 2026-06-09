-- Migracion para pasar de un solo seudonimo publico en civic_users
-- a un modelo con tabla separada de alias publicos y clave de acceso.

USE proyecto_civico;

ALTER TABLE civic_users
  ADD COLUMN clave_hash VARCHAR(255) NOT NULL AFTER seudonimo_secreto;

CREATE TABLE civic_user_public_aliases (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  seudonimo_publico VARCHAR(60) NOT NULL,
  es_principal TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_civic_user_public_aliases_alias (seudonimo_publico),
  KEY idx_civic_user_public_aliases_user_id (user_id),
  CONSTRAINT fk_civic_user_public_aliases_user
    FOREIGN KEY (user_id) REFERENCES civic_users (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO civic_user_public_aliases (user_id, seudonimo_publico, es_principal)
SELECT id, seudonimo_publico, 1
FROM civic_users;

ALTER TABLE civic_users
  DROP INDEX uq_civic_users_seudonimo_publico,
  DROP COLUMN seudonimo_publico;
