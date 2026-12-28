-- =====================================================
-- AsisNota: datos de prueba (para una base de datos NUEVA y vacía)
-- Primero ejecuta asisnota.sql y después este archivo.
-- Usuarios de prueba:
--   Directora: ana@escuela.com      / Ana12345
--   Maestra:   damaris@escuela.com  / Damaris123
-- Cambia estas contraseñas antes de usar el sistema en una escuela real.
-- =====================================================

USE asisnota;

-- Para que las tildes y la ñ se guarden bien aunque se ejecute desde la terminal
SET NAMES utf8mb4;

INSERT INTO escuela (id, nombre, direccion, telefono) VALUES
  (1, 'Escuela de prueba', 'Zona 1', '5555-0000');

INSERT INTO usuarios (escuela_id, nombre, apellido, correo, contrasena, rol) VALUES
  (1, 'Ana', 'López', 'ana@escuela.com', '$2y$10$jotsMGwjzgkT9kHHGsROfe3CEOwoWFiVsVqZ4/9e6kelLhE3RRG3a', 'director'),
  (1, 'Damaris', 'Perez', 'damaris@escuela.com', '$2y$10$yPbKUgTxV64UE4vNMWHiEOGeFDxKdbpmLmtwfrhgUZ/VyxLTNVQbO', 'maestro');

INSERT INTO periodos (escuela_id, anio, numero, nombre, fecha_inicio, fecha_fin) VALUES
  (1, 2026, 1, 'Primer bimestre',  '2026-01-15', '2026-03-15'),
  (1, 2026, 2, 'Segundo bimestre', '2026-03-16', '2026-05-15'),
  (1, 2026, 3, 'Tercer bimestre',  '2026-05-16', '2026-07-15'),
  (1, 2026, 4, 'Cuarto bimestre',  '2026-07-16', '2026-09-30');

INSERT INTO grados (escuela_id, nombre, seccion) VALUES
  (1, 'Primero Básico', 'A'),
  (1, 'Primero Básico', 'B');

-- Matemáticas la da Damaris; Idioma Español queda sin maestro
INSERT INTO clases (grado_id, maestro_id, nombre)
  SELECT g.id, u.id, 'Matemáticas' FROM grados g, usuarios u
  WHERE g.nombre = 'Primero Básico' AND g.seccion = 'A' AND u.correo = 'damaris@escuela.com';
INSERT INTO clases (grado_id, maestro_id, nombre)
  SELECT g.id, NULL, 'Idioma Español' FROM grados g
  WHERE g.nombre = 'Primero Básico' AND g.seccion = 'A';

INSERT INTO alumnos (grado_id, codigo_carnet, nombre, apellido)
  SELECT g.id, '000123', 'María', 'García' FROM grados g WHERE g.nombre = 'Primero Básico' AND g.seccion = 'A';
INSERT INTO alumnos (grado_id, codigo_carnet, nombre, apellido)
  SELECT g.id, '000124', 'Pedro', 'Méndez' FROM grados g WHERE g.nombre = 'Primero Básico' AND g.seccion = 'A';
INSERT INTO alumnos (grado_id, codigo_carnet, nombre, apellido)
  SELECT g.id, 'A-0456', 'Carlos', 'Ruiz' FROM grados g WHERE g.nombre = 'Primero Básico' AND g.seccion = 'B';
