<?php
// Iniciar sesión
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['idusuario'])) {
    echo "<div class='error'>Debes estar logueado para ver las publicaciones.</div>";
    exit;
}

$idusuario = $_SESSION['idusuario'];

// Conectar a la base de datos
$host = 'localhost';
$usuario = 'root';
$contraseña = '';
$base_de_datos = 'redsocial';
$conn = new mysqli($host, $usuario, $contraseña, $base_de_datos);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Obtener las publicaciones más recientes con el conteo de "Me gusta" y comentarios
$sql = "SELECT p.idpublicacion, p.contenido, p.fecha_publicacion, u.nombre_usuario, u.imagen_perfil,
            (SELECT COUNT(*) FROM me_gusta m WHERE m.idpublicacion = p.idpublicacion) AS total_likes,
            (SELECT COUNT(*) FROM comentarios c WHERE c.idpublicacion = p.idpublicacion) AS total_comments
        FROM publicaciones p
        JOIN usuarios u ON p.idusuario = u.idusuario
        ORDER BY p.fecha_publicacion DESC";

$result = $conn->query($sql);

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f3f3f3;
        }

        .header {
            background-color: #2c3e50;
            color: white;
            padding: 15px;
            display: flex;
            justify-content: center;
        }

        .nav {
            display: flex;
            justify-content: center;
            gap: 50px;
        }

        .nav a {
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .nav img {
            width: 40px;
            height: 40px;
        }

        .container {
            width: 100%;
            min-height: 100vh;
            background-color: white;
            display: flex;
            padding: 20px;
            box-sizing: border-box;
        }

        .publicaciones {
            width: 100%;
            max-width: 100%; /* Ajustado al 100% */
            margin-left: 0;
        }

        /* Estilo de las publicaciones */
        .publicacion {
            background-color: white;
            margin: 15px 0;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            width: 100%; /* Ocupar todo el ancho */
            box-sizing: border-box;
        }

        .publicacion:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }

        .publicacion p {
            margin: 0;
            display: flex;
            align-items: center;
            font-size: 16px;
        }

        .publicacion img {
            width: 50px;
            height: 50px;
            margin-right: 15px;
            border-radius: 50%; /* Hace la imagen de perfil circular */
            object-fit: cover;
        }

        .publicacion small {
            font-size: 12px;
            color: #888;
        }

        /* Estilo de los botones */
        .botones-publicacion {
            display: flex;
            gap: 20px;
            margin-top: 15px;
        }

        .boton {
            background-color: transparent;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 16px;
        }

        .boton img {
            width: 30px;
            height: 30px;
            border-radius: 0%; /* Eliminar cualquier borde redondeado en el botón */
        }

        .contador {
            font-size: 14px;
            color: #333;
        }

        .error {
            background-color: #f8d7da;
            padding: 10px;
            margin: 10px auto;
            border-radius: 5px;
            color: red;
            max-width: 600px;
            text-align: center;
        }
        .post-content {
            white-space: pre-wrap; /* Permite saltos de línea y que el texto se ajuste */
            word-wrap: break-word; /* Rompe palabras largas si es necesario */
            font-size: 16px;
            line-height: 1.5;
            color: #2c3e50;
            margin-top: 10px;
    }
    </style>
</head>
<body>
    <div class="header">
        <div class="nav">
            <a href="inicio.php">
                <img src="imagenes/casa.png" alt="Inicio">
            </a>
            <a href="buscar.php">
                <img src="imagenes/lupa.png" alt="Buscar">
            </a>
            <a href="editar_perfil.php">
                <img src="imagenes/lapiz.png" alt="Editar perfil">
            </a>
            <a href="perfil.php">
                <img src="imagenes/usuario.png" alt="Perfil">
            </a>
            <a href="notificaciones.php">
                <img src="imagenes/campana.png" alt="Notificaciones">
            </a>
            <a href="enviar_mensaje.php">
                <img src="imagenes/sobre.png" alt="Mensajes">
            </a>
        </div>
    </div>

    <div class="container">
        <div class="publicaciones">

            <?php
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    echo "<div class='publicacion'>";
                    echo "<p><img src='" . htmlspecialchars($row['imagen_perfil']) . "' alt='Perfil'> ";
                    echo "<strong>" . htmlspecialchars($row['nombre_usuario']) . ":</strong> " . htmlspecialchars($row['contenido']) . "</p>";
                    echo "<small>" . $row['fecha_publicacion'] . "</small>";

                    // Botones de interacción
                    echo "<div class='botones-publicacion'>";
                    // Botón de Me gusta (sin imagen redonda)
                    echo "<button class='boton like-btn' data-id='" . $row['idpublicacion'] . "'>
                            <img src='imagenes/like.png' alt='Me gusta'> 
                            <span class='contador' id='like-count-" . $row['idpublicacion'] . "'>" . $row['total_likes'] . "</span>
                          </button>";

                    // Botón de comentarios
                    echo "<a href='subir_comentarios.php?idpublicacion=" . $row['idpublicacion'] . "' class='boton'>
                            <img src='imagenes/comentario.png' alt='Comentarios'> 
                            <span class='contador'>" . $row['total_comments'] . "</span>
                          </a>";

                    echo "</div>";
                    echo "</div>";
                }
            } else {
                echo "<div class='error'>No hay publicaciones disponibles.</div>";
            }
            ?>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const botonesLike = document.querySelectorAll('.like-btn');

        botonesLike.forEach(boton => {
            boton.addEventListener('click', () => {
                const idPublicacion = boton.getAttribute('data-id');

                fetch('dar_me_gusta.php?idpublicacion=' + idPublicacion, { method: 'GET' })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const contador = document.getElementById('like-count-' + idPublicacion);
                        contador.textContent = data.new_count;

                        // Mostrar mensaje según la acción
                        if (data.action === "added") {
                            alert("¡Se dio 'Me gusta' correctamente! 👍");
                        } else if (data.action === "removed") {
                            alert("Se ha eliminado el 'Me gusta' correctamente.");
                        }
                    }
                })
                .catch(error => console.error('Error al dar me gusta:', error));
            });
        });
    });
    </script>
</body>
</html>
