-- =====================================================
-- AsisNota (Asistencia + Notas)
-- Paso 1: crear la base de datos y la tabla "escuela"
-- =====================================================

-- 1. Crear la base de datos (si no existe) con soporte para tildes y ñ
CREATE DATABASE IF NOT EXISTS asisnota
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- 2. Usar la base de datos
USE asisnota;

-- 3. Tabla "escuela": guarda cada escuela y sus reglas de notas
CREATE TABLE IF NOT EXISTS escuela (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  nombre          VARCHAR(150) NOT NULL,
  direccion       VARCHAR(200),
  telefono        VARCHAR(20),
  puntos_zona     INT NOT NULL DEFAULT 70,
  puntos_examen   INT NOT NULL DEFAULT 30,
  max_puntos_lab  INT NOT NULL DEFAULT 10,
  nota_minima     INT NOT NULL DEFAULT 60,
  cantidad_periodos INT NOT NULL DEFAULT 4,

  -- Regla: zona + examen siempre deben sumar 100
  CONSTRAINT chk_zona_examen_100 CHECK (puntos_zona + puntos_examen = 100),

  -- Debe haber al menos 1 período en el año
  CONSTRAINT chk_cantidad_periodos CHECK (cantidad_periodos >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabla "periodos": los períodos de cada escuela (bimestres, trimestres, etc.)
CREATE TABLE IF NOT EXISTS periodos (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  escuela_id    INT NOT NULL,
  anio          INT NOT NULL,
  numero        INT NOT NULL,
  nombre        VARCHAR(50) NOT NULL,
  fecha_inicio  DATE NOT NULL,
  fecha_fin     DATE NOT NULL,
  cerrado       TINYINT NOT NULL DEFAULT 0,   -- 1 = cerrado: ya no se pueden cambiar sus notas

  -- Cada período pertenece a una escuela que debe existir
  CONSTRAINT fk_periodos_escuela FOREIGN KEY (escuela_id) REFERENCES escuela(id),

  -- Una escuela no puede repetir el mismo número de período en el mismo año
  CONSTRAINT uq_periodo_escuela_anio_numero UNIQUE (escuela_id, anio, numero),

  -- La fecha de fin no puede ser antes que la de inicio
  CONSTRAINT chk_fechas_periodo CHECK (fecha_fin >= fecha_inicio),

  -- El número de período empieza en 1
  CONSTRAINT chk_numero_periodo CHECK (numero >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabla "usuarios": las personas que entran al sistema (Etapa 1: director y maestros)
CREATE TABLE IF NOT EXISTS usuarios (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  escuela_id  INT NOT NULL,
  nombre      VARCHAR(100) NOT NULL,
  apellido    VARCHAR(100) NOT NULL,
  correo      VARCHAR(150) NOT NULL,
  contrasena  VARCHAR(255) NOT NULL,
  rol         ENUM('director', 'maestro') NOT NULL,
  activo      TINYINT NOT NULL DEFAULT 1,

  -- Cada usuario pertenece a una escuela que debe existir
  CONSTRAINT fk_usuarios_escuela FOREIGN KEY (escuela_id) REFERENCES escuela(id),

  -- No puede haber dos usuarios con el mismo correo
  CONSTRAINT uq_usuarios_correo UNIQUE (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabla "grados": los grados y secciones de cada escuela (ej. Primero Básico, sección A)
CREATE TABLE IF NOT EXISTS grados (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  escuela_id  INT NOT NULL,
  nombre      VARCHAR(50) NOT NULL,
  seccion     VARCHAR(5) NOT NULL DEFAULT 'A',

  -- Cada grado pertenece a una escuela que debe existir
  CONSTRAINT fk_grados_escuela FOREIGN KEY (escuela_id) REFERENCES escuela(id),

  -- Una escuela no puede repetir el mismo grado con la misma sección
  CONSTRAINT uq_grados_escuela_nombre_seccion UNIQUE (escuela_id, nombre, seccion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabla "clases": los cursos de cada grado y el maestro que los da
CREATE TABLE IF NOT EXISTS clases (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  grado_id    INT NOT NULL,
  maestro_id  INT NULL,
  nombre      VARCHAR(100) NOT NULL,

  -- Cada clase pertenece a un grado que debe existir
  CONSTRAINT fk_clases_grado FOREIGN KEY (grado_id) REFERENCES grados(id),

  -- El maestro debe ser un usuario que exista (puede quedar vacío si aún no hay maestro)
  CONSTRAINT fk_clases_maestro FOREIGN KEY (maestro_id) REFERENCES usuarios(id),

  -- Un grado no puede tener dos clases con el mismo nombre
  CONSTRAINT uq_clases_grado_nombre UNIQUE (grado_id, nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabla "alumnos": los estudiantes, con el código de su carnet (código de barras)
CREATE TABLE IF NOT EXISTS alumnos (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  grado_id       INT NOT NULL,
  codigo_carnet  VARCHAR(30) NOT NULL,
  nombre         VARCHAR(100) NOT NULL,
  apellido       VARCHAR(100) NOT NULL,
  activo         TINYINT NOT NULL DEFAULT 1,

  -- Cada alumno está en un grado que debe existir
  CONSTRAINT fk_alumnos_grado FOREIGN KEY (grado_id) REFERENCES grados(id),

  -- No puede haber dos alumnos con el mismo código de carnet
  CONSTRAINT uq_alumnos_codigo_carnet UNIQUE (codigo_carnet)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabla "asistencia_entrada": registra cuando el alumno entra a la escuela (al escanear su carnet)
--    Si un alumno no tiene registro en un día, significa que faltó.
CREATE TABLE IF NOT EXISTS asistencia_entrada (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  alumno_id  INT NOT NULL,
  fecha      DATE NOT NULL DEFAULT (CURRENT_DATE),
  hora       TIME NOT NULL DEFAULT (CURRENT_TIME),

  -- El alumno debe existir
  CONSTRAINT fk_entrada_alumno FOREIGN KEY (alumno_id) REFERENCES alumnos(id),

  -- Un alumno solo puede tener una entrada por día
  CONSTRAINT uq_entrada_alumno_fecha UNIQUE (alumno_id, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabla "asistencia_clase": registra la asistencia del alumno en cada clase (al escanear su carnet)
--     Si un alumno no tiene registro en una clase ese día, significa que faltó a esa clase.
CREATE TABLE IF NOT EXISTS asistencia_clase (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  alumno_id  INT NOT NULL,
  clase_id   INT NOT NULL,
  fecha      DATE NOT NULL DEFAULT (CURRENT_DATE),
  hora       TIME NOT NULL DEFAULT (CURRENT_TIME),

  -- El alumno y la clase deben existir
  CONSTRAINT fk_asis_clase_alumno FOREIGN KEY (alumno_id) REFERENCES alumnos(id),
  CONSTRAINT fk_asis_clase_clase  FOREIGN KEY (clase_id)  REFERENCES clases(id),

  -- Un alumno solo puede registrarse una vez por clase en el mismo día
  CONSTRAINT uq_asis_clase_alumno_clase_fecha UNIQUE (alumno_id, clase_id, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabla "notas": la nota de cada alumno, en cada clase, en cada período (bimestre)
--     Nota del bimestre = zona + examen + laboratorio, pero nunca más de 100 (lo calcula el programa).
--     La nota final del año NO se guarda: el programa suma los bimestres y divide entre
--     escuela.cantidad_periodos (un bimestre sin nota cuenta como 0). Gana si es >= escuela.nota_minima.
CREATE TABLE IF NOT EXISTS notas (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  alumno_id    INT NOT NULL,
  clase_id     INT NOT NULL,
  periodo_id   INT NOT NULL,
  zona         DECIMAL(5,2) NOT NULL DEFAULT 0,
  examen       DECIMAL(5,2) NOT NULL DEFAULT 0,
  laboratorio  DECIMAL(5,2) NOT NULL DEFAULT 0,

  -- El alumno, la clase y el período deben existir
  CONSTRAINT fk_notas_alumno  FOREIGN KEY (alumno_id)  REFERENCES alumnos(id),
  CONSTRAINT fk_notas_clase   FOREIGN KEY (clase_id)   REFERENCES clases(id),
  CONSTRAINT fk_notas_periodo FOREIGN KEY (periodo_id) REFERENCES periodos(id),

  -- Un alumno tiene una sola nota por clase en cada período
  CONSTRAINT uq_notas_alumno_clase_periodo UNIQUE (alumno_id, clase_id, periodo_id),

  -- No se permiten puntos negativos
  CONSTRAINT chk_notas_no_negativas CHECK (zona >= 0 AND examen >= 0 AND laboratorio >= 0),

  -- Zona + examen (la nota normal) no puede pasar de 100
  CONSTRAINT chk_notas_normal_max_100 CHECK (zona + examen <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Tabla "intentos_login": guarda los intentos FALLIDOS de iniciar sesión.
--     Sirve para bloquear por un rato a quien prueba muchas contraseñas.
CREATE TABLE IF NOT EXISTS intentos_login (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  correo   VARCHAR(150) NOT NULL,
  ip       VARCHAR(45) NOT NULL,
  momento  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  -- Índices: para buscar rápido los intentos recientes por correo o por IP
  INDEX idx_intentos_correo (correo, momento),
  INDEX idx_intentos_ip (ip, momento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
