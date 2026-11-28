<?php
session_start();

// Verificar que el usuario esté logueado
if (!isset($_SESSION['idusuario'])) {
    echo json_encode(['success' => false, 'message' => 'No estás logueado.']);
    exit;
}

// Conexión a la base de datos
$conexion = new mysqli('localhost', 'root', '', 'redsocial');

// Verificar la conexión
if ($conexion->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos.']);
    exit;
}

$idusuario = $_SESSION['idusuario'];
$idpublicacion = isset($_GET['idpublicacion']) ? (int)$_GET['idpublicacion'] : 0;

if ($idpublicacion <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de publicación inválido.']);
    $conexion->close();
    exit;
}

// Verificar si el usuario ya dio "Me gusta"
$sql = "SELECT COUNT(*) AS ya_dio_me_gusta FROM me_gusta WHERE idpublicacion = ? AND idusuario = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("ii", $idpublicacion, $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();
$like = $resultado->fetch_assoc()['ya_dio_me_gusta'];

if ($like > 0) {
    // Quitar el "Me gusta"
    $sql = "DELETE FROM me_gusta WHERE idpublicacion = ? AND idusuario = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $idpublicacion, $idusuario);
    $stmt->execute();
    $accion = 'removed';
} else {
    // Agregar el "Me gusta"
    $sql = "INSERT INTO me_gusta (idpublicacion, idusuario) VALUES (?, ?)";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $idpublicacion, $idusuario);
    $stmt->execute();
    $accion = 'added';
}

// Obtener el nuevo contador de "Me gusta"
$sql = "SELECT COUNT(*) AS total_me_gusta FROM me_gusta WHERE idpublicacion = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $idpublicacion);
$stmt->execute();
$resultado = $stmt->get_result();
$totalMeGusta = $resultado->fetch_assoc()['total_me_gusta'];

// Respuesta con el número actualizado
echo json_encode([
    'success' => true,
    'action' => $accion,
    'new_count' => $totalMeGusta
]);

$stmt->close();
$conexion->close();
?>

