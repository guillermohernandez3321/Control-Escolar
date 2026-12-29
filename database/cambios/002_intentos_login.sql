-- =====================================================
-- AsisNota: cambio 002 — límite de intentos en el login
-- Ejecútalo UNA sola vez en tu base de datos que ya existe.
-- (Si creas la base desde cero con asisnota.sql, NO hace falta.)
-- =====================================================

USE asisnota;

-- Tabla nueva: guarda los intentos FALLIDOS de iniciar sesión
CREATE TABLE IF NOT EXISTS intentos_login (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  correo   VARCHAR(150) NOT NULL,
  ip       VARCHAR(45) NOT NULL,
  momento  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_intentos_correo (correo, momento),
  INDEX idx_intentos_ip (ip, momento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SHOW TABLES;
