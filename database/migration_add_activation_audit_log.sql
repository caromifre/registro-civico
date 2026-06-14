-- Migracion para crear la tabla de auditoria del circuito de activacion y registro.

CREATE TABLE IF NOT EXISTS civic_user_audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  user_email VARCHAR(190) NOT NULL,
  accion VARCHAR(120) NOT NULL,
  modulo VARCHAR(120) NOT NULL,
  contexto_json JSON DEFAULT NULL,
  fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_civic_user_audit_logs_user_id (user_id),
  KEY idx_civic_user_audit_logs_user_email (user_email),
  KEY idx_civic_user_audit_logs_accion (accion),
  CONSTRAINT fk_civic_user_audit_logs_user
    FOREIGN KEY (user_id) REFERENCES civic_users (id)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
