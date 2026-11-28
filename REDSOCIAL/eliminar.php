<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['idusuario'])) {
    header("Location: iniciosesion.html");
    exit;
}

$servidor = "localhost";
$usuario = "root";
$contraseña_db = "";
$baseDeDatos = "redsocial";

// Crear conexión
$conexion = new mysqli($servidor, $usuario, $contraseña_db, $baseDeDatos);

// Verificar la conexión
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

// Obtener el ID del usuario
$idusuario = $_SESSION['idusuario'];

// Verificar que se ha pasado un ID de publicación válido
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $idpublicacion = (int) $_GET['eliminar']; // Asegurar que es un número entero
    
    // Verificar si la publicación pertenece al usuario
    $sqlVerificar = "SELECT idpublicacion FROM publicaciones WHERE idpublicacion = ? AND idusuario = ?";
    $stmt = $conexion->prepare($sqlVerificar);
    $stmt->bind_param("ii", $idpublicacion, $idusuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        // Si la publicación pertenece al usuario, proceder a eliminarla
        $sqlEliminar = "DELETE FROM publicaciones WHERE idpublicacion = ?";
        $stmt = $conexion->prepare($sqlEliminar);
        $stmt->bind_param("i", $idpublicacion);
        
        if ($stmt->execute()) {
            // Redirigir al perfil después de la eliminación
            header("Location: perfil.php");
            exit;
        } else {
            echo "Error al eliminar la publicación.";
        }
    } else {
        echo "No tienes permiso para eliminar esta publicación.";
    }
    $stmt->close();
} else {
    echo "ID de publicación no válido.";
}

// Cerrar la conexión
$conexion->close();
?>
