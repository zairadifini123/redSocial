<?php
session_start();
if (!isset($_SESSION['idusuario'])) {
    die("Acceso denegado.");
}

$idusuario = $_SESSION['idusuario'];
$idGrupo = isset($_GET['idgrupo']) ? (int)$_GET['idgrupo'] : 0;

$conexion = new mysqli("localhost", "root", "", "redsocial");

if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

// Si se envió una búsqueda
$busqueda = isset($_POST['buscar']) ? $_POST['buscar'] : '';

// Obtener los usuarios que aún NO están en el grupo y que coincidan con la búsqueda
$sql = "SELECT u.idusuario, u.nombre, u.apellido, IFNULL(u.imagen_perfil, 'imagenes/default-profile.png') AS imagen_perfil
        FROM usuarios u
        WHERE u.idusuario NOT IN (SELECT idusuario FROM miembros_grupo WHERE idgrupo = ?)
        AND (u.nombre LIKE ? OR u.apellido LIKE ?)";

$stmt = $conexion->prepare($sql);
$searchTerm = "%" . $busqueda . "%"; // Agregar el wildcard % para la búsqueda
$stmt->bind_param("iss", $idGrupo, $searchTerm, $searchTerm);
$stmt->execute();
$resultado = $stmt->get_result();
$usuariosDisponibles = $resultado->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Si se envían datos para agregar usuarios al grupo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['usuarios'])) {
    $usuariosSeleccionados = $_POST['usuarios'];

    $sqlAgregarMiembro = "INSERT INTO miembros_grupo (idgrupo, idusuario) VALUES (?, ?)";
    $stmtAgregar = $conexion->prepare($sqlAgregarMiembro);

    foreach ($usuariosSeleccionados as $usuario) {
        $stmtAgregar->bind_param("ii", $idGrupo, $usuario);
        $stmtAgregar->execute();
    }
    $stmtAgregar->close();

    // Redirigir de vuelta al chat del grupo
    header("Location: chat_grupo.php?idgrupo=$idGrupo");
    exit;
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Miembros</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
        }
        .user-list {
            max-width: 400px;
            margin: auto;
            text-align: left;
        }
        .user-item {
            display: flex;
            align-items: center;
            margin: 10px 0;
        }
        .user-item img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }
        .search-box {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<h2>Selecciona usuarios para agregar al grupo</h2>

<!-- Formulario de búsqueda -->
<form method="POST" class="search-box">
    <input type="text" name="buscar" placeholder="Buscar por nombre o apellido" value="<?= htmlspecialchars($busqueda) ?>">
    <button type="submit">Buscar</button>
</form>

<form method="POST">
    <div class="user-list">
        <?php foreach ($usuariosDisponibles as $usuario): ?>
            <div class="user-item">
                <img src="<?= htmlspecialchars($usuario['imagen_perfil']) ?>" alt="Foto">
                <label>
                    <input type="checkbox" name="usuarios[]" value="<?= $usuario['idusuario'] ?>">
                    <?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']) ?>
                </label>
            </div>
        <?php endforeach; ?>
    </div>
    <br>
    <button type="submit">Agregar al Grupo</button>
</form>

</body>
</html>
