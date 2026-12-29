@echo off
REM =====================================================
REM AsisNota: copia de seguridad de la base de datos
REM Guarda TODA la base "asisnota" en un archivo .sql con la fecha y la hora.
REM - Doble clic: hace una copia ahora.
REM - Con la palabra "auto" (respaldo.bat auto): para el Programador de tareas (no se detiene a esperar).
REM Borra solo las copias de hace mas de %DIAS% dias.
REM =====================================================
chcp 65001 >nul
setlocal

REM ---------- 1. Configuracion (revisa estas rutas) ----------
REM Donde esta mysqldump (viene con MySQL 8.0)
set "MYSQLDUMP=C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe"
REM Archivo con el usuario y la contrasena de MySQL (esta junto a este .bat)
set "CONFIG=%~dp0respaldo.cnf"
REM Carpeta donde se guardan las copias (FUERA de htdocs, para que nadie las descargue por internet)
set "DESTINO=%USERPROFILE%\Documents\AsisNota_respaldos"
REM Cuantos dias se guardan las copias
set "DIAS=30"
set "AUTO=%~1"

REM ---------- 2. Revisar que todo exista ----------
if not exist "%MYSQLDUMP%" (
    echo ERROR: no encuentro mysqldump en:
    echo   %MYSQLDUMP%
    echo Revisa la ruta en la parte 1 de este archivo.
    goto :error
)
if not exist "%CONFIG%" (
    echo ERROR: falta el archivo respaldo.cnf junto a este .bat
    echo Copia respaldo.ejemplo.cnf como respaldo.cnf y escribe tu contrasena de MySQL.
    goto :error
)
if not exist "%DESTINO%" mkdir "%DESTINO%"

REM ---------- 3. Nombre del archivo con fecha y hora: asisnota_2026-12-29_1800.sql ----------
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HHmm"') do set "FECHA=%%i"
set "ARCHIVO=%DESTINO%\asisnota_%FECHA%.sql"

REM ---------- 4. Hacer la copia ----------
echo Haciendo la copia de seguridad...
"%MYSQLDUMP%" --defaults-extra-file="%CONFIG%" --single-transaction --default-character-set=utf8mb4 --databases asisnota --result-file="%ARCHIVO%"
if errorlevel 1 (
    echo ERROR: mysqldump no pudo hacer la copia. Revisa la contrasena en respaldo.cnf
    echo y que MySQL este encendido.
    if exist "%ARCHIVO%" del "%ARCHIVO%"
    goto :error
)

REM ---------- 5. Borrar las copias viejas (mas de %DIAS% dias) ----------
forfiles /p "%DESTINO%" /m asisnota_*.sql /d -%DIAS% /c "cmd /c del @path" >nul 2>nul

echo.
echo Listo. Copia guardada en:
echo   %ARCHIVO%
if /i not "%AUTO%"=="auto" pause
endlocal
exit /b 0

:error
if /i not "%AUTO%"=="auto" pause
endlocal
exit /b 1
