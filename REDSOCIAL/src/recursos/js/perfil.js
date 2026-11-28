document.addEventListener("DOMContentLoaded", function () {
    const botonesMenu = document.querySelectorAll(".boton-menu-publicacion");
    const botonesMeGusta = document.querySelectorAll(".boton-me-gusta");

    botonesMenu.forEach(function (boton) {
        boton.addEventListener("click", function (evento) {
            evento.stopPropagation();
            const menu = boton.nextElementSibling;

            document.querySelectorAll(".contenido-menu").forEach(function (otroMenu) {
                if (otroMenu !== menu) {
                    otroMenu.classList.remove("abierto");
                }
            });

            if (menu) {
                menu.classList.toggle("abierto");
            }
        });
    });

    document.addEventListener("click", function () {
        document.querySelectorAll(".contenido-menu").forEach(function (menu) {
            menu.classList.remove("abierto");
        });
    });

    botonesMeGusta.forEach(function (boton) {
        boton.addEventListener("click", function () {
            const idPublicacion = boton.getAttribute("data-id");
            const contador = document.getElementById("contador-likes-" + idPublicacion);

            if (contador) {
                const valorActual = parseInt(contador.textContent, 10);
                contador.textContent = valorActual + 1;
            }
        });
    });
});