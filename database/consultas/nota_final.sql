-- =====================================================
-- AsisNota: nota final del año por alumno y clase
-- - Nota de cada bimestre = zona + examen + laboratorio, máximo 100
-- - Nota final = suma de bimestres ÷ escuela.cantidad_periodos
--   (un bimestre sin nota cuenta como 0, porque no suma nada)
-- - GANA si nota final >= escuela.nota_minima
-- =====================================================
USE asisnota;

SELECT
  a.nombre,
  a.apellido,
  c.nombre AS clase,
  SUM(LEAST(n.zona + n.examen + n.laboratorio, 100)) AS puntos_sumados,
  ROUND(SUM(LEAST(n.zona + n.examen + n.laboratorio, 100)) / e.cantidad_periodos, 2) AS nota_final,
  IF(SUM(LEAST(n.zona + n.examen + n.laboratorio, 100)) / e.cantidad_periodos >= e.nota_minima,
     'GANA', 'PIERDE') AS resultado
FROM notas n
JOIN alumnos  a ON a.id = n.alumno_id
JOIN clases   c ON c.id = n.clase_id
JOIN periodos p ON p.id = n.periodo_id
JOIN grados   g ON g.id = a.grado_id
JOIN escuela  e ON e.id = g.escuela_id
WHERE p.anio = 2026
GROUP BY a.id, c.id, e.id;
