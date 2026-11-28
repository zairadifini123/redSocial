<?php
session_start();
include 'conexion.php'; // Conexión a la base de datos

// Verifica si el usuario está logueado
if (!isset($_SESSION['idusuario'])) {
    header("Location: login.php"); // Redirige si no está logueado
    exit();
}

$idusuario = $_SESSION['idusuario']; // ID del usuario logueado
$idgrupo = isset($_GET['idgrupo']) ? $_GET['idgrupo'] : 0; // Obtén el ID del grupo desde la URL

// Verifica que se haya enviado un ID de grupo
if ($idgrupo == 0) {
    echo "ID de grupo no válido.";
    exit();
}

// Eliminar al usuario del grupo en la tabla miembros_grupo
$query = "DELETE FROM miembros_grupo WHERE idusuario = ? AND idgrupo = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $idusuario, $idgrupo);

if ($stmt->execute()) {
    // Redirigir a la página de enviar mensaje después de salir del grupo
    header("Location: enviar_mensaje.php");
    exit();
} else {
    echo "Hubo un error al salir del grupo.";
}

$stmt->close();
$conn->close();
?>
