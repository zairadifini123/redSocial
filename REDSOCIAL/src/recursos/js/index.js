document.addEventListener('DOMContentLoaded', () => {
    const botonesLike = document.querySelectorAll('.boton-me-gusta');

    botonesLike.forEach(boton => {
        boton.addEventListener('click', () => {
            const idPublicacion = boton.getAttribute('data-id');
            const contador = document.getElementById('like-count-' + idPublicacion);

            if (!contador) {
                return;
            }

            let cantidadActual = parseInt(contador.textContent, 10);
            if (isNaN(cantidadActual)) {
                cantidadActual = 0;
            }

            const estaMarcado = boton.classList.contains('me-gusta-activo');

            if (estaMarcado) {
                boton.classList.remove('me-gusta-activo');
                contador.textContent = cantidadActual - 1;
                alert('Se ha eliminado el "Me gusta" correctamente.');
            } else {
                boton.classList.add('me-gusta-activo');
                contador.textContent = cantidadActual + 1;
                alert('¡Se dio "Me gusta" correctamente! 👍');
            }
        });
    });
});