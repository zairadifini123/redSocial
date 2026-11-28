<?php
// Iniciar sesión para obtener el idusuario desde la sesión
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['idusuario'])) {
    echo "<div class='error'>Debes estar logueado para eliminar comentarios.</div>";
    exit;
}

// Obtener el ID del comentario a eliminar
if (isset($_GET['eliminar'])) {
    $idcomentario = $_GET['eliminar'];
    $idpublicacion = $_GET['idpublicacion'];

    // Conectar a la base de datos
    $host = 'localhost';
    $usuario = 'root';
    $contraseña = '';
    $base_de_datos = 'redsocial';
    $conn = new mysqli($host, $usuario, $contraseña, $base_de_datos);

    if ($conn->connect_error) {
        die("Conexión fallida: " . $conn->connect_error);
    }

    // Obtener el idusuario del comentario para verificar si es el propietario
    $sql = "SELECT idusuario FROM comentarios WHERE idcomentario = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idcomentario);
    $stmt->execute();
    $result = $stmt->get_result();
    $comentario = $result->fetch_assoc();

    // Verificar si el usuario actual es el propietario del comentario
    if ($comentario['idusuario'] == $_SESSION['idusuario']) {
        // Eliminar el comentario de la base de datos
        $sql = "DELETE FROM comentarios WHERE idcomentario = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $idcomentario);

        if ($stmt->execute()) {
            // Redirigir de vuelta a la publicación con los comentarios
            header("Location: subir_comentarios.php?idpublicacion=" . $idpublicacion);
            exit();
        } else {
            echo "<div class='error'>Error al eliminar el comentario: " . $stmt->error . "</div>";
        }
    } else {
        echo "<div class='error'>No tienes permiso para eliminar este comentario.</div>";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "<div class='error'>No se ha proporcionado un ID de comentario válido.</div>";
}
?>




