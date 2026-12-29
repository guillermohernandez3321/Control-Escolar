-- =====================================================
-- AsisNota: cambio 001 — cerrar períodos
-- Ejecútalo UNA sola vez en tu base de datos que ya existe.
-- (Si creas la base desde cero con asisnota.sql, NO hace falta: ya trae la columna.)
-- =====================================================

USE asisnota;

-- Columna nueva: 0 = abierto (se pueden poner notas), 1 = cerrado (ya no se pueden cambiar)
ALTER TABLE periodos
  ADD COLUMN cerrado TINYINT NOT NULL DEFAULT 0 AFTER fecha_fin;

SELECT id, anio, numero, nombre, cerrado FROM periodos;
