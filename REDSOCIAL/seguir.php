<?php
session_start();

if (!isset($_SESSION['idusuario'])) {
    header("Location: iniciosesion.html");
    exit;
}

include 'conexion.php';  // Asegúrate de incluir la conexión

$idusuario = $_SESSION['idusuario'];
$idseguido = isset($_GET['id']) ? intval($_GET['id']) : 0;  // Obtenemos el ID del usuario seguido desde la URL

if ($idseguido > 0 && $idusuario !== $idseguido) {
    // Verificar si ya sigue al usuario
    $check_sql = "SELECT COUNT(*) as total FROM seguidores WHERE idseguidor = ? AND idseguido = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $idusuario, $idseguido);
    $stmt->execute();
    $result = $stmt->get_result();
    $ya_sigue = $result->fetch_assoc()['total'] > 0;

    if (!$ya_sigue) {
        // Insertar en la tabla de seguidores
        $insert_sql = "INSERT INTO seguidores (idseguidor, idseguido) VALUES (?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("ii", $idusuario, $idseguido);
        $stmt->execute();
        
        // Incrementar contador de seguidores del usuario seguido
        $update_seguido = "UPDATE usuarios SET seguidores = seguidores + 1 WHERE idusuario = ?";
        $stmt = $conn->prepare($update_seguido);
        $stmt->bind_param("i", $idseguido);
        $stmt->execute();

        // Incrementar contador de seguidos del usuario que sigue
        $update_seguidor = "UPDATE usuarios SET seguidos = seguidos + 1 WHERE idusuario = ?";
        $stmt = $conn->prepare($update_seguidor);
        $stmt->bind_param("i", $idusuario);
        $stmt->execute();
    } else {
        // Si ya sigue al usuario, eliminar la relación
        $delete_sql = "DELETE FROM seguidores WHERE idseguidor = ? AND idseguido = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("ii", $idusuario, $idseguido);
        $stmt->execute();
        
        // Decrementar contador de seguidores del usuario seguido
        $update_seguido = "UPDATE usuarios SET seguidores = seguidores - 1 WHERE idusuario = ?";
        $stmt = $conn->prepare($update_seguido);
        $stmt->bind_param("i", $idseguido);
        $stmt->execute();

        // Decrementar contador de seguidos del usuario que sigue
        $update_seguidor = "UPDATE usuarios SET seguidos = seguidos - 1 WHERE idusuario = ?";
        $stmt = $conn->prepare($update_seguidor);
        $stmt->bind_param("i", $idusuario);
        $stmt->execute();
    }
}

// Redirigir de vuelta al perfil del usuario seguido
header("Location: perfil_usuario.php?id=" . $idseguido);
exit;
?>
