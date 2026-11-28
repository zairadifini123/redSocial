<?php
// Iniciar sesión para obtener el ID del usuario logueado
session_start();
if (!isset($_SESSION['idusuario'])) {
    die("Acceso denegado. Debes iniciar sesión.");
}
$idusuario = $_SESSION['idusuario'];

// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "redsocial"; // Asegúrate de que el nombre sea correcto

$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica si la conexión fue exitosa
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Establecer codificación de caracteres a UTF-8
$conn->set_charset("utf8");

// Consulta para obtener notificaciones detalladas
$sql = "
    -- Notificaciones de Me Gusta
    SELECT 'Me Gusta' AS tipo, CONCAT(u.nombre, ' ', u.apellido, ' le dio Me Gusta a tu publicación: ', p.contenido) AS mensaje, mg.fecha_me_gusta AS fecha, 'like.png' AS imagen
    FROM me_gusta mg
    JOIN publicaciones p ON mg.idpublicacion = p.idpublicacion
    JOIN usuarios u ON mg.idusuario = u.idusuario
    WHERE p.idusuario = $idusuario

    UNION ALL

    -- Notificaciones de Comentarios
    SELECT 'Comentario' AS tipo, CONCAT(u.nombre, ' ', u.apellido, ' comentó: ', c.comentario) AS mensaje, c.fecha_comentario AS fecha, 'comentario.png' AS imagen
    FROM comentarios c
    JOIN publicaciones p ON c.idpublicacion = p.idpublicacion
    JOIN usuarios u ON c.idusuario = u.idusuario
    WHERE p.idusuario = $idusuario

    UNION ALL

    -- Notificaciones de Mensajes
    SELECT 'Mensaje' AS tipo, CONCAT('Mensaje de ', u.nombre, ' ', u.apellido, ': ', m.mensaje) AS mensaje, m.fecha_envio AS fecha, 'sobre.png' AS imagen
    FROM mensajes m
    JOIN usuarios u ON m.idremitente = u.idusuario
    WHERE m.iddestinatario = $idusuario

    UNION ALL

    -- Notificaciones de Seguimiento
    SELECT 'Seguimiento' AS tipo, CONCAT(u.nombre, ' ', u.apellido, ' comenzó a seguirte') AS mensaje, s.fecha_seguimiento AS fecha, 'seguidor.png' AS imagen
    FROM seguidores s
    JOIN usuarios u ON s.idseguidor = u.idusuario
    WHERE s.idseguido = $idusuario

    UNION ALL

    -- Notificaciones personalizadas
    SELECT n.tipo AS tipo, n.mensaje AS mensaje, n.fecha AS fecha, 'campana.png' AS imagen
    FROM notificaciones n
    WHERE n.idusuario = $idusuario

    ORDER BY fecha DESC;
";

// Ejecutar la consulta
$result = $conn->query($sql);

// Verificar si se encontraron resultados
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificaciones</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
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
            width: 80%;
            margin: 20px auto;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .titulo {
            font-size: 24px;
            margin-bottom: 20px;
            color: #333;
        }

        .notificacion {
            background-color: #fff;
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
        }

        .notificacion img {
            width: 40px;
            height: 40px;
            margin-right: 15px;
        }

        .notificacion strong {
            font-size: 18px;
            color: #2c3e50;
        }

        .notificacion em {
            font-size: 12px;
            color: #7f8c8d;
            display: block;
            margin-top: 10px;
        }

        .notificacion p {
            margin: 10px 0;
        }

        .tipo {
            font-weight: bold;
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
        <?php
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                echo "<div class='notificacion'>";
                // Mostrar la imagen correspondiente a la notificación
                echo "<img src='imagenes/" . htmlspecialchars($row["imagen"]) . "' alt='" . htmlspecialchars($row["tipo"]) . "'>";
                echo "<div>";
                echo "<p class='tipo'>" . htmlspecialchars($row["tipo"]) . ":</p>";
                echo "<p>" . htmlspecialchars($row["mensaje"]) . "</p>";
                echo "<em>Fecha: " . htmlspecialchars($row["fecha"]) . "</em>";
                echo "</div>";
                echo "</div>";
            }
        } else {
            echo "<p>No tienes notificaciones nuevas.</p>";
        }

        $conn->close();
        ?>
    </div>

</body>
</html>
