<?php
// =====================================================
// AsisNota: funciones que se usan en muchas páginas
// =====================================================

// 1. e(): versión corta de htmlspecialchars.
//    Úsala SIEMPRE que muestres un dato en la página.
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// 2. Token CSRF: un código secreto que va escondido en cada formulario.
//    Si una página falsa intenta enviar el formulario, no conoce el código y se rechaza.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Escribe el campo escondido dentro de un <form>
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Revisa el token al recibir un formulario. Si no coincide, detiene todo.
function csrf_verificar(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(400);
        die('La página expiró o el formulario no es válido. Regresa y vuelve a intentarlo.');
    }
}

// 3. Mensajes "flash": se guardan antes de redirigir y se muestran UNA vez
//    en la siguiente página. Tipos: exito, error, aviso.
function guardar_mensaje(string $tipo, string $texto): void
{
    $_SESSION['mensajes'][] = ['tipo' => $tipo, 'texto' => $texto];
}

function mostrar_mensajes(): void
{
    foreach ($_SESSION['mensajes'] ?? [] as $m) {
        echo '<p class="' . e($m['tipo']) . '">' . e($m['texto']) . '</p>';
    }
    unset($_SESSION['mensajes']);
}

// 4. Redirigir a otra página y terminar.
//    Después de guardar, siempre redirigimos (Post/Redirect/Get):
//    así F5 no vuelve a enviar el formulario.
function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// 5. Leer un número entero entre $min y $max. Devuelve null si no es válido.
function entero($valor, int $min, int $max): ?int
{
    $n = filter_var($valor, FILTER_VALIDATE_INT);
    if ($n === false || $n < $min || $n > $max) {
        return null;
    }
    return $n;
}

// 6. Revisar que una fecha tenga el formato AAAA-MM-DD y exista de verdad.
function fecha_valida($texto): bool
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $texto);
    return $d !== false && $d->format('Y-m-d') === $texto;
}

// 7. ¿El error de MySQL es por un dato repetido (UNIQUE)? Código 1062.
function es_duplicado(PDOException $ex): bool
{
    return ($ex->errorInfo[1] ?? null) === 1062;
}

// 8. ¿El error de MySQL es porque el dato ya se está usando en otra tabla (FOREIGN KEY)? Código 1451.
//    Ejemplo: borrar un grado que ya tiene alumnos.
function esta_en_uso(PDOException $ex): bool
{
    return ($ex->errorInfo[1] ?? null) === 1451;
}

// 9. Botón "Eliminar" que pide confirmación antes de enviar.
function boton_eliminar(int $id, string $pregunta, string $accion_url = ''): string
{
    $action = $accion_url !== '' ? ' action="' . e($accion_url) . '"' : '';
    return '<form method="post" class="en-linea"' . $action
         . ' onsubmit="return confirm(\'' . e(addslashes($pregunta)) . '\')">'
         . csrf_campo()
         . '<input type="hidden" name="accion" value="eliminar">'
         . '<input type="hidden" name="id" value="' . $id . '">'
         . '<button type="submit" class="boton-peligro">Eliminar</button>'
         . '</form>';
}

// 10. La fecha de hoy según MySQL (la misma que usa la asistencia)
function hoy(PDO $conexion): string
{
    return (string) $conexion->query('SELECT CURDATE()')->fetchColumn();
}

// 11. Hora para mostrar: "07:15". Las marcas a mano de otro día se guardan con 00:00 y se muestran como "a mano".
function hora_corta($hora): string
{
    $h = substr((string) $hora, 0, 5);
    return $h === '00:00' ? 'a mano' : $h;
}
