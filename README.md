# AsisNota (Asistencia + Notas)

Sistema web para escuelas que controla la **asistencia** y las **notas** de los alumnos.
Hecho con **PHP y MySQL**, sin frameworks. Sirve para **varias escuelas**: cada una configura sus propias reglas.

> Proyecto en desarrollo, hecho paso a paso como proyecto de aprendizaje.

---

## Funciones

| Función | Estado |
|---|---|
| Base de datos completa (9 tablas con reglas y relaciones) | ✅ Lista |
| Cálculo de la nota final y si el alumno gana o pierde | ✅ Probado en SQL |
| Conexión PHP ↔ MySQL | ✅ Lista |
| Inicio y cierre de sesión (director y maestros) | ✅ Listo |
| Registrar asistencia con lector de código de barras | ⬜ Pendiente |
| Páginas para registrar maestros, grados, clases y alumnos | ⬜ Pendiente |
| Ingreso de notas | ⬜ Pendiente |
| Acceso para alumnos y papás | ⬜ Más adelante |

---

## Tecnologías

| Lenguaje | Para qué se usa |
|---|---|
| **PHP** | La lógica: sesiones, contraseñas, cálculos |
| **SQL (MySQL 8)** | La base de datos |
| **HTML** | La estructura de las páginas |
| **CSS** | El diseño (un solo archivo: `public/css/style.css`) |
| **JavaScript** | Solo donde haga falta (más adelante) |

---

## Estructura del proyecto

| Carpeta / archivo | Qué contiene |
|---|---|
| `config/conexion.ejemplo.php` | Plantilla de la conexión a la base de datos |
| `config/conexion.php` | Conexión real con tu contraseña (**no se sube a GitHub**) |
| `database/asisnota.sql` | Crea la base de datos y las 9 tablas |
| `database/consultas/nota_final.sql` | Consulta que calcula la nota final del año |
| `includes/seguridad.php` | Protege las páginas: si no hay sesión, manda al login |
| `includes/encabezado.php` | Parte de arriba de las páginas internas (barra azul) |
| `includes/pie.php` | Parte de abajo de las páginas internas |
| `public/login.php` | Inicio de sesión |
| `public/inicio.php` | Página principal (protegida) |
| `public/salir.php` | Cierra la sesión |
| `public/prueba_conexion.php` | Prueba de conexión (borrar antes de usar en una escuela real) |
| `public/css/style.css` | Estilos de todo el sistema |
| `CLAUDE.md` | Notas del avance del proyecto |

---

## Base de datos

| Tabla | Qué guarda |
|---|---|
| `escuela` | Cada escuela y sus reglas: puntos de zona y examen, máximo de laboratorio, nota mínima y cantidad de períodos |
| `periodos` | Bimestres, trimestres, etc. de cada escuela y año |
| `usuarios` | Director y maestros (contraseñas encriptadas) |
| `grados` | Grados y secciones (Primero Básico A, B…) |
| `clases` | Cursos de cada grado y el maestro que los da |
| `alumnos` | Estudiantes con el código de su carnet |
| `asistencia_entrada` | Hora en que el alumno entró a la escuela |
| `asistencia_clase` | Asistencia del alumno en cada clase |
| `notas` | Zona, examen y laboratorio de cada alumno, clase y período |

### Reglas de notas

| Regla | Detalle |
|---|---|
| Nota de cada bimestre | zona + examen + laboratorio, **máximo 100** |
| Zona + examen | Siempre suman 100 como máximo (el laboratorio es ayuda extra) |
| Nota final del año | Suma de los bimestres ÷ cantidad de períodos (4). **No se guarda: se calcula** |
| Bimestre sin nota | Cuenta como **0** |
| Gana el año | Nota final **≥ 60** (equivale a 240 puntos en 4 bimestres) |

La nota mínima (60) y la cantidad de períodos (4) se guardan en la tabla `escuela`, así cada escuela puede cambiarlas.

---

## Instalación (Windows)

**Necesitas:** XAMPP (solo Apache), MySQL 8 y MySQL Workbench.

1. **Copia el proyecto** en `C:\xampp\htdocs\AsisNota`.
2. **Crea la base de datos:** abre `database/asisnota.sql` en MySQL Workbench y ejecútalo con el rayo ⚡.
3. **Configura la conexión:** copia `config/conexion.ejemplo.php` como `config/conexion.php` y escribe tu contraseña de MySQL.
4. **Enciende Apache** en XAMPP. No enciendas el MySQL de XAMPP si ya usas MySQL 8 aparte, porque los dos usan el puerto 3306.
5. **Prueba la conexión:** abre `http://localhost/AsisNota/public/prueba_conexion.php`.
6. **Inicia sesión:** abre `http://localhost/AsisNota/public/login.php`.

### Crear el primer usuario

La base de datos empieza vacía. Para crear una escuela y un director de prueba, ejecuta esto en Workbench:

```sql
USE asisnota;

INSERT INTO escuela (nombre) VALUES ('Escuela de prueba');

INSERT INTO usuarios (escuela_id, nombre, apellido, correo, contrasena, rol)
VALUES (1, 'Ana', 'López', 'ana@escuela.com',
        '$2y$10$vDbzW7K2d40ExJM1Fj5QWudQXOqzKGEMLnyNsYjzt1RdQNSnP4zAW', 'director');
```

La contraseña de prueba es `Ana12345`. **Cámbiala antes de usar el sistema en una escuela real.**

---

## Seguridad

- Las contraseñas se guardan **encriptadas** (`password_hash` / `password_verify`).
- Las consultas usan **consultas preparadas** (`prepare` + `?`) contra inyección SQL.
- Los datos que se muestran pasan por `htmlspecialchars`.
- Cerrar sesión borra la sesión completa (`salir.php`).
- `config/conexion.php` está en `.gitignore` para no publicar la contraseña.
