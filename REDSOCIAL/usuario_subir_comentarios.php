<?php
// Iniciar sesión para obtener el idusuario desde la sesión
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['idusuario'])) {
    echo "<div class='error'>Debes estar logueado para publicar comentarios.</div>";
    exit;
}

$idusuario = $_SESSION['idusuario'];  // Obtienes el idusuario de la sesión

// Conectar a la base de datos
$host = 'localhost';
$usuario = 'root';
$contraseña = '';
$base_de_datos = 'redsocial';
$conn = new mysqli($host, $usuario, $contraseña, $base_de_datos);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Verificar si se envió el formulario y si el comentario no está vacío
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comentario']) && !empty($_POST['comentario'])) {
    $idpublicacion = $_POST['idpublicacion'];
    $comentario = $_POST['comentario'];

    // Insertar el comentario en la base de datos
    $sql = "INSERT INTO comentarios (idpublicacion, idusuario, comentario) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iis", $idpublicacion, $idusuario, $comentario);

    if ($stmt->execute()) {
        echo "<div class='respuesta'>Comentario publicado exitosamente.</div>";
    } else {
        echo "<div class='error'>Error al publicar el comentario: " . $stmt->error . "</div>";
    }

    $stmt->close();
} else {
    echo "<div class='error'>Por favor, escribe un comentario antes de publicar.</div>";
}

// Mostrar los comentarios
$idpublicacion = isset($_GET['idpublicacion']) ? $_GET['idpublicacion'] : 0;

if ($idpublicacion == 0) {
    echo "<div class='error'>No se ha proporcionado un ID de publicación válido.</div>";
    exit;
}

$sql = "SELECT c.idcomentario, c.comentario, c.fecha_comentario, u.nombre_usuario, u.imagen_perfil, c.comentario_padre, c.idusuario
        FROM comentarios c
        JOIN usuarios u ON c.idusuario = u.idusuario
        WHERE c.idpublicacion = ?
        ORDER BY c.fecha_comentario ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idpublicacion);
$stmt->execute();
$result = $stmt->get_result();

$comentarios = [];

while ($row = $result->fetch_assoc()) {
    if ($row['comentario_padre'] === NULL) {
        // Asignamos el idcomentario y el resto de los datos
        $comentarios[$row['idcomentario']] = [
            'idcomentario' => $row['idcomentario'],
            'comentario' => $row['comentario'],
            'fecha_comentario' => $row['fecha_comentario'],
            'nombre_usuario' => $row['nombre_usuario'],
            'imagen_perfil' => $row['imagen_perfil'],
            'respuestas' => [],
            'idusuario' => $row['idusuario']
        ];
    } else {
        $comentarios[$row['comentario_padre']]['respuestas'][] = [
            'comentario' => $row['comentario'],
            'fecha_comentario' => $row['fecha_comentario'],
            'nombre_usuario' => $row['nombre_usuario'],
            'imagen_perfil' => $row['imagen_perfil']
        ];
    }
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comentarios</title>
    <style>
        .comentario-form {
            background-color: #f4f4f4;
            padding: 20px;
            border-radius: 5px;
            width: 100%;
            max-width: 600px;
            margin: 20px auto;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .comentario-form textarea {
            width: 100%;
            height: 100px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            resize: vertical;
            font-size: 16px;
        }

        .comentario-form button {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .comentario-form button:hover {
            background-color: #0056b3;
        }

        .comentario {
            background-color: #f9f9f9;
            margin: 10px auto;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            position: relative;
        }

        .comentario p {
            margin: 0;
            display: flex;
            align-items: center;
        }

        .comentario img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }

        .comentario small {
            font-size: 12px;
            color: #888;
        }

        .respuesta {
            margin-left: 30px;
            background-color: #eaf5ea;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            color: green;
        }

        .respuesta p {
            margin: 0;
            display: flex;
            align-items: center;
        }

        .respuesta img {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            margin-right: 10px;
        }

        .error {
            background-color: #f8d7da;
            padding: 10px;
            margin: 10px auto;
            border-radius: 5px;
            color: red;
            max-width: 600px;
        }

        .mensaje {
            margin-top: 10px;
        }

        .menu {
            position: absolute;
            right: 10px;
            top: 10px;
            display: none;
            background-color: white;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 5px;
            width: 150px;
            z-index: 1000;
        }

        .menu a {
            padding: 10px;
            text-decoration: none;
            color: #333;
            display: block;
            border-bottom: 1px solid #ddd;
        }

        .menu a:last-child {
            border-bottom: none;
        }

        .menu a:hover {
            background-color: #f1f1f1;
        }

        .comentario:hover .menu {
            display: block;
        }

        .three-dots {
            cursor: pointer;
            font-size: 20px;
            color: #333;
        }
    </style>
</head>
<body>
    <!-- Formulario para agregar un comentario -->
    <form method="post" class="comentario-form">
        <textarea name="comentario" placeholder="Escribe tu comentario..." required></textarea>
        <button type="submit">Publicar comentario</button>
        <input type="hidden" name="idpublicacion" value="<?php echo isset($_GET['idpublicacion']) ? $_GET['idpublicacion'] : 0; ?>">
    </form>

    <div class="mensaje">
        <!-- Aquí se mostrarán los mensajes de éxito o error -->
    </div>

    <!-- Mostrar los comentarios debajo del formulario -->
    <div class="comentarios">
        <?php
        foreach ($comentarios as $comentario) {
            echo "<div class='comentario'>";
            echo "<p><img src='" . $comentario['imagen_perfil'] . "' alt='Perfil'> ";
            echo "<strong>" . $comentario['nombre_usuario'] . ":  </strong> " . $comentario['comentario'] . "</p>";
            echo "<small>" . $comentario['fecha_comentario'] . "</small>";

            // Menú de tres puntos con opciones para editar y eliminar si el usuario es el propietario
            if ($comentario['idusuario'] == $_SESSION['idusuario']) {
                echo "<span class='three-dots'></span>";
                echo "<div class='menu'>";
                // Ahora se incluye idcomentario en la URL para la edición y eliminación
                echo "<a href='editar_comentario.php?idcomentario=" . $comentario['idcomentario'] . "&idpublicacion=" . $_GET['idpublicacion'] . "'>Editar</a>";
                echo "<a href='eliminar_comentario.php?eliminar=" . $comentario['idcomentario'] . "&idpublicacion=" . $_GET['idpublicacion'] . "'>Eliminar</a>";
                echo "</div>";
            }

            // Mostrar las respuestas a los comentarios
            foreach ($comentario['respuestas'] as $respuesta) {
                echo "<div class='respuesta'>";
                echo "<p><img src='" . $respuesta['imagen_perfil'] . "' alt='Perfil'> ";
                echo "<strong>" . $respuesta['nombre_usuario'] . ":  </strong> " . $respuesta['comentario'] . "</p>";
                echo "<small>" . $respuesta['fecha_comentario'] . "</small>";
                echo "</div>";
            }

            echo "</div>";
        }
        ?>
    </div>

    <button style="background-color: #3498db; color: white; padding: 10px 20px; border-radius: 5px; margin: 20px auto; display: block; border: none; cursor: pointer;" onclick="regresarAlPerfil()">
        Ir al inicio
    </button>

    <script>
        // Función para regresar al inicio
        function regresarAlPerfil() {
            // Redirigir al usuario a inicio.php
            window.location.href = 'inicio.php';
        }
    </script>

</body>
</html>
