<?php
session_start();
if (!isset($_SESSION['idusuario'])) {
    echo json_encode(['error' => 'Usuario no autenticado']);
    exit;
}

$servidor = "localhost";
$usuario = "root";
$contraseña_db = "";
$baseDeDatos = "redsocial";

$conexion = new mysqli($servidor, $usuario, $contraseña_db, $baseDeDatos);
if ($conexion->connect_error) {
    echo json_encode(['error' => 'Error de conexión a la base de datos']);
    exit;
}

$idusuario = $_SESSION['idusuario'];
$idpublicacion = $_POST['idpublicacion'] ?? null;

if (!$idpublicacion) {
    echo json_encode(['error' => 'ID de publicación no proporcionado']);
    exit;
}

// Verificar si ya existe un "Me gusta"
$sqlVerificar = "SELECT idmegusta FROM me_gusta WHERE idusuario = ? AND idpublicacion = ?";
$stmt = $conexion->prepare($sqlVerificar);
$stmt->bind_param("ii", $idusuario, $idpublicacion);
$stmt->execute();
$resultado = $stmt->get_result();
$yaLeGusta = $resultado->num_rows > 0;
$stmt->close();

if ($yaLeGusta) {
    // Si ya existe, eliminar el "Me gusta"
    $sqlEliminar = "DELETE FROM me_gusta WHERE idusuario = ? AND idpublicacion = ?";
    $stmt = $conexion->prepare($sqlEliminar);
    $stmt->bind_param("ii", $idusuario, $idpublicacion);
    $stmt->execute();
    $stmt->close();

    $mensaje = "Se eliminó el me gusta correctamente.";
} else {
    // Si no existe, agregar el "Me gusta"
    $sqlInsertar = "INSERT INTO me_gusta (idusuario, idpublicacion) VALUES (?, ?)";
    $stmt = $conexion->prepare($sqlInsertar);
    $stmt->bind_param("ii", $idusuario, $idpublicacion);
    $stmt->execute();
    $stmt->close();

    $mensaje = "Se dio me gusta correctamente.";
}

// Obtener el nuevo total de "Me gusta"
$sqlContar = "SELECT COUNT(*) AS total_likes FROM me_gusta WHERE idpublicacion = ?";
$stmt = $conexion->prepare($sqlContar);
$stmt->bind_param("i", $idpublicacion);
$stmt->execute();
$resultado = $stmt->get_result();
$totalLikes = $resultado->fetch_assoc()['total_likes'];
$stmt->close();

$conexion->close();

echo json_encode([
    'success' => true,
    'message' => $mensaje,
    'likes' => $totalLikes
]);
?>
