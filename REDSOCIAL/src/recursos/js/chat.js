document.addEventListener("DOMContentLoaded", function () {
    const contenedorMensajes = document.getElementById("mensajesChat");
    const botonAdjuntar = document.getElementById("botonAdjuntar");
    const inputImagen = document.getElementById("imagen");
    const vistaPrevia = document.getElementById("vistaPreviaImagen");

    if (contenedorMensajes) {
        contenedorMensajes.scrollTop = contenedorMensajes.scrollHeight;
    }

    if (botonAdjuntar && inputImagen) {
        botonAdjuntar.addEventListener("click", function () {
            inputImagen.click();
        });
    }

    if (inputImagen && vistaPrevia) {
        inputImagen.addEventListener("change", function (evento) {
            const archivo = evento.target.files[0];

            if (!archivo) {
                return;
            }

            const lector = new FileReader();
            lector.onload = function () {
                vistaPrevia.innerHTML = '<img src="' + lector.result + '" alt="Vista previa" class="imagen-mensaje">';
            };
            lector.readAsDataURL(archivo);
        });
    }
});