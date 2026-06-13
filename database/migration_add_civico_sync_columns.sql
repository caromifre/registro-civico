-- Migracion para agregar columnas de activacion y vinculacion con Civico.
-- Permite registrar el ID del usuario provisionado en WordPress/BuddyBoss
-- y deja preparada la tabla para una futura activacion por email.

ALTER TABLE civic_users
  ADD COLUMN estado_activacion ENUM('pendiente', 'activa', 'bloqueada') NOT NULL DEFAULT 'activa' AFTER estado,
  ADD COLUMN token_activacion_hash VARCHAR(255) DEFAULT NULL AFTER estado_activacion,
  ADD COLUMN token_activacion_expira_en DATETIME DEFAULT NULL AFTER token_activacion_hash,
  ADD COLUMN fecha_activacion DATETIME DEFAULT NULL AFTER token_activacion_expira_en,
  ADD COLUMN civico_user_id BIGINT UNSIGNED DEFAULT NULL AFTER fecha_activacion,
  ADD UNIQUE KEY uq_civic_users_civico_user_id (civico_user_id);
