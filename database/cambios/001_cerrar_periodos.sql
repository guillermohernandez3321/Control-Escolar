


USE asisnota;

ALTER TABLE periodos
  ADD COLUMN cerrado TINYINT NOT NULL DEFAULT 0 AFTER fecha_fin;

SELECT id, anio, numero, nombre, cerrado FROM periodos;
