<?php
// Iniciar sesión para obtener el idusuario desde la sesión
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['idusuario'])) {
    echo "<div class='error'>Debes estar logueado para editar comentarios.</div>";
    exit;
}

// Obtener el ID del comentario a editar
if (isset($_GET['idcomentario'])) {
    $idcomentario = $_GET['idcomentario'];

    // Conectar a la base de datos
    $host = 'localhost';
    $usuario = 'root';
    $contraseña = '';
    $base_de_datos = 'redsocial';
    $conn = new mysqli($host, $usuario, $contraseña, $base_de_datos);

    if ($conn->connect_error) {
        die("Conexión fallida: " . $conn->connect_error);
    }

    // Obtener el comentario para mostrarlo en el formulario
    $sql = "SELECT comentario, idusuario, idpublicacion FROM comentarios WHERE idcomentario = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idcomentario);
    $stmt->execute();
    $result = $stmt->get_result();
    $comentario = $result->fetch_assoc();

    // Verificar si el comentario existe y si el usuario actual es el propietario
    if ($comentario && $comentario['idusuario'] == $_SESSION['idusuario']) {
        $comentario_texto = $comentario['comentario'];
        $idpublicacion = $comentario['idpublicacion'];
    } else {
        echo "<div class='error'>No tienes permiso para editar este comentario o el comentario no existe.</div>";
        exit;
    }

    $stmt->close();
    $conn->close();
} else {
    echo "<div class='error'>No se ha proporcionado un ID de comentario válido.</div>";
    exit;
}

// Verificar si se ha enviado el formulario con el nuevo comentario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nuevo_comentario = $_POST['comentario'];

    // Conectar nuevamente para actualizar el comentario
    $conn = new mysqli($host, $usuario, $contraseña, $base_de_datos);

    if ($conn->connect_error) {
        die("Conexión fallida: " . $conn->connect_error);
    }

    // Actualizar el comentario en la base de datos
    $sql = "UPDATE comentarios SET comentario = ? WHERE idcomentario = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $nuevo_comentario, $idcomentario);

    if ($stmt->execute()) {
        // Redirigir a la página de comentarios de la publicación
        header("Location: subir_comentarios.php?idpublicacion=" . $idpublicacion);
        exit();
    } else {
        echo "<div class='error'>Error al actualizar el comentario: " . $stmt->error . "</div>";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Comentario</title>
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

        .error {
            background-color: #f8d7da;
            padding: 10px;
            margin: 10px auto;
            border-radius: 5px;
            color: red;
            max-width: 600px;
        }
    </style>
</head>
<body>
    <!-- Formulario para editar el comentario -->
    <form method="post" class="comentario-form">
        <textarea name="comentario" required><?php echo htmlspecialchars($comentario_texto); ?></textarea>
        <button type="submit">Guardar cambios</button>
        <input type="hidden" name="idcomentario" value="<?php echo $idcomentario; ?>">
        <input type="hidden" name="idpublicacion" value="<?php echo $idpublicacion; ?>">
    </form>
    
    <a href="subir_comentarios.php?idpublicacion=<?php echo $idpublicacion; ?>">
        <button style="background-color: #3498db; color: white; padding: 10px 20px; border-radius: 5px; margin: 20px auto; display: block; border: none; cursor: pointer;">
            Volver a los comentarios
        </button>
    </a>
</body>
</html>
