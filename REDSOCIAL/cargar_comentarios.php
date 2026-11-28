<?php
// cargar_comentarios.php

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

if (isset($_POST['idpublicacion'])) {
    $idpublicacion = $_POST['idpublicacion'];

    // Obtener los comentarios de la publicación
    $sqlComentarios = "SELECT c.contenido, u.nombre_usuario, c.fecha_comentario 
                       FROM comentarios c 
                       JOIN usuarios u ON c.idusuario = u.idusuario
                       WHERE c.idpublicacion = ?
                       ORDER BY c.fecha_comentario DESC";
    $stmt = $conexion->prepare($sqlComentarios);
    $stmt->bind_param("i", $idpublicacion);
    $stmt->execute();
    $resultado = $stmt->get_result();

    // Crear un arreglo para los comentarios
    $comentarios = [];
    while ($row = $resultado->fetch_assoc()) {
        $comentarios[] = $row;
    }

    echo json_encode($comentarios);
}

$conexion->close();
?>
