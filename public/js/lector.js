// =====================================================
// AsisNota: ayuda para el lector de código de barras
// El lector funciona como un teclado: escribe el código y presiona Enter.
// Este código mantiene la casilla del carnet SIEMPRE lista para escanear.
// =====================================================

document.addEventListener('DOMContentLoaded', function () {
    var casilla = document.getElementById('carnet');
    if (!casilla) {
        return;
    }

    // 1. Al abrir la página, poner el cursor en la casilla
    casilla.focus();

    // 2. Si la casilla pierde el cursor (alguien hizo clic en otro lado),
    //    devolverlo después de un momento
    casilla.addEventListener('blur', function () {
        setTimeout(function () {
            // Solo si no se está usando otra casilla o lista
            var activo = document.activeElement;
            if (!activo || activo === document.body) {
                casilla.focus();
            }
        }, 300);
    });

    // 3. Evitar enviar la casilla vacía (por ejemplo, un Enter accidental)
    casilla.form.addEventListener('submit', function (evento) {
        if (casilla.value.trim() === '') {
            evento.preventDefault();
            casilla.focus();
        }
    });
});
