# AsisNota (Asistencia + Notas)

Sistema web para escuelas que controla la **asistencia** y las **notas** de los alumnos.
Hecho con **PHP y MySQL**, sin frameworks. Sirve para **varias escuelas**: cada una configura sus propias reglas
y solo ve sus propios datos.

---

## Funciones

| Función | Quién la usa |
|---|---|
| Inicio y cierre de sesión (contraseñas encriptadas) | Todos |
| Mi perfil: cambiar la propia contraseña | Todos |
| Menú y permisos según el rol (director / maestro) | Todos |
| Configuración de la escuela: puntos de zona, examen, laboratorio, nota mínima y cantidad de períodos | Director |
| Períodos (bimestres, trimestres…): agregar, editar, eliminar, **cerrar y reabrir** | Director |
| Maestros: agregar, editar, activar, desactivar y restablecer contraseña | Director |
| Grados y secciones: agregar, editar y eliminar | Director |
| Clases: crear, editar, eliminar y asignar maestro | Director |
| Alumnos: registrar con código de carnet, editar, eliminar, retirar y reactivar | Director |
| Asistencia de entrada con lector de código de barras, marcar a mano (olvidó el carnet) y quitar marcas | Director y maestros |
| Asistencia en clase con lector, marcar presente a mano y quitar marcas (solo alumnos del grado) | Maestro (sus clases) y director |
| Reporte de faltas por fecha | Director y maestros |
| Ingreso de notas por clase y período, validadas con las reglas de la escuela | Maestro (sus clases) y director |
| Nota final del año y resultado GANA / PIERDE | Maestro (sus clases) y director |
| Acceso para alumnos y papás | ⬜ Más adelante |

### Reglas de notas

| Regla | Detalle |
|---|---|
| Nota de cada período | zona + examen + laboratorio, **máximo 100** |
| Zona + examen | Suman 100 (configurable); el laboratorio es ayuda extra |
| Nota final del año | Suma de los períodos ÷ cantidad de períodos. **No se guarda: se calcula** |
| Período sin nota | Cuenta como **0** |
| Gana el año | Nota final **≥ nota mínima** (60 por defecto) |

---

## Tecnologías

| Lenguaje | Para qué se usa |
|---|---|
| **PHP 8** | La lógica: sesiones, permisos, validaciones, cálculos |
| **SQL (MySQL 8)** | La base de datos |
| **HTML + CSS** | Las páginas y su diseño (`public/css/style.css`, se adapta al celular) |
| **JavaScript** | Mantener lista la casilla del lector (`public/js/lector.js`) |

---

## Estructura del proyecto

| Carpeta / archivo | Qué contiene |
|---|---|
| `config/conexion.ejemplo.php` | Plantilla de la conexión a la base de datos |
| `config/conexion.php` | Conexión real con tu contraseña (**no se sube a GitHub**) |
| `database/asisnota.sql` | Crea la base de datos y sus 10 tablas |
| `database/datos_prueba.sql` | Escuela, usuarios, grados, clases, alumnos y períodos de prueba |
| `database/cambios/` | Cambios para una base que ya existe (ejecutar una sola vez, en orden) |
| `database/consultas/nota_final.sql` | La consulta de la nota final, para probarla en Workbench |
| `includes/sesion.php` | Inicia la sesión de forma segura |
| `includes/funciones.php` | Funciones comunes: `e()`, token CSRF, mensajes, validaciones |
| `includes/seguridad.php` | Protege las páginas, revisa que el usuario siga activo y maneja los permisos |
| `includes/encabezado.php`, `pie.php` | Parte de arriba (con el menú) y de abajo de las páginas internas |
| `public/` | Las páginas: `login`, `inicio`, `perfil`, `escuela`, `periodos`, `maestros`, `grados`, `clases`, `alumnos`, `asistencia_entrada`, `asistencia_clase`, `reporte_faltas`, `notas`, `nota_final`, `salir` |
| `.htaccess` en `config`, `includes` y `database` | Impiden abrir esas carpetas desde el navegador |

---

## Instalación (Windows)

**Necesitas:** XAMPP (Apache) y MySQL 8 con MySQL Workbench.

1. **Copia el proyecto** en `C:\xampp\htdocs\AsisNota`.
2. **Crea la base de datos:** abre `database/asisnota.sql` en Workbench y ejecútalo con el rayo ⚡.
3. **(Opcional) Datos de prueba:** ejecuta `database/datos_prueba.sql` en una base **nueva y vacía**.
4. **Configura la conexión:** copia `config/conexion.ejemplo.php` como `config/conexion.php` y escribe tu contraseña de MySQL.
5. **Enciende Apache** en XAMPP. Si ya usas MySQL 8 aparte, no enciendas el MySQL de XAMPP (los dos usan el puerto 3306).
6. **Entra:** `http://localhost/AsisNota/public/login.php`

### Usuarios de prueba (con `datos_prueba.sql`)

| Rol | Correo | Contraseña |
|---|---|---|
| Directora | ana@escuela.com | Ana12345 |
| Maestra | damaris@escuela.com | Damaris123 |

**Cambia estas contraseñas antes de usar el sistema en una escuela real**, y borra `public/prueba_conexion.php`.

---

> Un período **cerrado** ya no deja cambiar sus notas (ni al maestro ni al director) hasta que el director lo reabra.

> El maestro corrige la asistencia **solo del día de hoy**; el director puede corregir **cualquier fecha pasada**.

> Solo se puede **eliminar** lo que todavía no se usa (por ejemplo, un grado sin alumnos o un alumno sin
> asistencia ni notas). Así nunca se pierde información; para un alumno que se va, se usa **Retirar**.

## Seguridad

- Contraseñas **encriptadas** (`password_hash` / `password_verify`).
- **Límite de intentos**: 5 fallos con el mismo correo (o 20 desde la misma red) bloquean el login 15 minutos.
- **Consultas preparadas** en todas las consultas (contra inyección SQL).
- Todo lo que se muestra pasa por `e()` (`htmlspecialchars`).
- **Token CSRF** en todos los formularios.
- Después de guardar, **redirige** (así F5 no repite el envío).
- Permisos por rol con `solo_director()` y filtro por escuela en cada consulta; el maestro solo usa **sus** clases.
- Si el director desactiva a un usuario, su sesión se cierra en la siguiente página.
- Cookie de sesión `httponly` y `samesite`.
- Carpetas internas protegidas con `.htaccess`; `config/conexion.php` está en `.gitignore`.
