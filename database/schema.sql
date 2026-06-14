-- Esquema inicial del sistema de registro civico.
-- Crea las tablas necesarias para usuarios, alias publicos, emails incompletos y bases futuras de API.

CREATE DATABASE IF NOT EXISTS proyecto_civico
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE proyecto_civico;

CREATE TABLE civic_users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(80) NOT NULL,
  apellido VARCHAR(80) NOT NULL,
  dni VARCHAR(20) NOT NULL,
  email VARCHAR(190) NOT NULL,
  celular_whatsapp VARCHAR(30) NOT NULL,
  seudonimo_secreto VARCHAR(60) NOT NULL,
  clave_hash VARCHAR(255) NOT NULL,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dispositivo VARCHAR(40) NOT NULL,
  navegador_nombre VARCHAR(80) NOT NULL,
  navegador_version VARCHAR(40) NOT NULL,
  sistema_operativo VARCHAR(80) NOT NULL,
  resolucion_pantalla VARCHAR(30) NOT NULL,
  user_agent TEXT NOT NULL,
  idioma VARCHAR(20) DEFAULT NULL,
  zona_horaria VARCHAR(80) DEFAULT NULL,
  ip_hash CHAR(64) DEFAULT NULL,
  estado ENUM('activo', 'bloqueado') NOT NULL DEFAULT 'activo',
  estado_activacion ENUM('pendiente', 'activa', 'bloqueada') NOT NULL DEFAULT 'activa',
  token_activacion_hash VARCHAR(255) DEFAULT NULL,
  token_activacion_expira_en DATETIME DEFAULT NULL,
  fecha_activacion DATETIME DEFAULT NULL,
  civico_user_id BIGINT UNSIGNED DEFAULT NULL,
  api_subject CHAR(36) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_civic_users_dni (dni),
  UNIQUE KEY uq_civic_users_email (email),
  UNIQUE KEY uq_civic_users_celular (celular_whatsapp),
  UNIQUE KEY uq_civic_users_seudonimo_secreto (seudonimo_secreto),
  UNIQUE KEY uq_civic_users_civico_user_id (civico_user_id),
  UNIQUE KEY uq_civic_users_api_subject (api_subject)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE civic_incomplete_emails (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL,
  fecha_primer_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_ultimo_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  origen VARCHAR(80) NOT NULL DEFAULT 'registro_web',
  dispositivo VARCHAR(40) NOT NULL,
  navegador_nombre VARCHAR(80) NOT NULL,
  navegador_version VARCHAR(40) NOT NULL,
  sistema_operativo VARCHAR(80) NOT NULL,
  resolucion_pantalla VARCHAR(30) NOT NULL,
  user_agent TEXT NOT NULL,
  idioma VARCHAR(20) DEFAULT NULL,
  zona_horaria VARCHAR(80) DEFAULT NULL,
  ip_hash CHAR(64) DEFAULT NULL,
  estado ENUM('pendiente', 'convertido', 'descartado') NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (id),
  UNIQUE KEY uq_civic_incomplete_emails_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE civic_api_clients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(120) NOT NULL,
  client_id CHAR(36) NOT NULL,
  client_secret_hash CHAR(255) NOT NULL,
  redirect_uri VARCHAR(500) DEFAULT NULL,
  estado ENUM('activo', 'pausado', 'revocado') NOT NULL DEFAULT 'pausado',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_civic_api_clients_client_id (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE civic_api_login_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  api_client_id BIGINT UNSIGNED DEFAULT NULL,
  fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resultado ENUM('permitido', 'rechazado') NOT NULL,
  detalle VARCHAR(255) DEFAULT NULL,
  ip_hash CHAR(64) DEFAULT NULL,
  user_agent TEXT DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_civic_api_login_events_user_id (user_id),
  KEY idx_civic_api_login_events_api_client_id (api_client_id),
  CONSTRAINT fk_civic_api_login_events_user
    FOREIGN KEY (user_id) REFERENCES civic_users (id)
    ON DELETE CASCADE,
  CONSTRAINT fk_civic_api_login_events_client
    FOREIGN KEY (api_client_id) REFERENCES civic_api_clients (id)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE civic_user_audit_logs (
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
