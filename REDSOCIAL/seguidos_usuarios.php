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

// Conectar a la base de datos
$conexion = new mysqli($servidor, $usuario, $contraseña_db, $baseDeDatos);
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

// Obtener el ID del usuario cuyo perfil se está viendo desde la URL
if (isset($_GET['id'])) {
    $idusuario_visto = $_GET['id'];  // ID del usuario cuyo perfil se está viendo
} else {
    // Si no se pasa el ID, redirigir al perfil del usuario logueado (por seguridad)
    $idusuario_visto = $_SESSION['idusuario'];
}

// Consulta para obtener los usuarios que el usuario visto está siguiendo
$sql = "
    SELECT u.idusuario, u.nombre_usuario, IFNULL(u.imagen_perfil, 'imagenes/default-profile.png') AS imagen_perfil
    FROM seguidores s
    JOIN usuarios u ON s.idseguido = u.idusuario
    WHERE s.idseguidor = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $idusuario_visto);
$stmt->execute();
$resultado = $stmt->get_result();

// Cerrar conexión después de obtener resultados
$stmt->close();
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguidos</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #fafafa;
            margin: 0;
            padding: 0;
        }

        h1 {
            margin: 30px 0 20px 40px;
            color: #333;
            font-size: 2em;
            text-align: left;
        }

        .user-list {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            margin-left: 40px;
            gap: 15px;
            max-width: 600px;
        }

        .user-item {
            display: flex;
            align-items: center;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 15px 20px;
            width: 100%;
            box-sizing: border-box;
            transition: transform 0.3s;
            cursor: pointer;
        }

        .user-item:hover {
            transform: translateX(10px);
        }

        .user-item img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
            border: 2px solid #ccc;
        }

        .user-item p {
            margin: 0;
            color: #333;
            font-weight: 600;
            font-size: 1.2em;
        }

        .empty-msg {
            color: #666;
            margin: 40px;
            font-size: 1.2em;
            text-align: left;
        }

        .back-btn {
            display: inline-block;
            margin: 30px 40px;
            padding: 12px 25px;
            background-color: #007BFF;
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
            font-weight: bold;
        }

        .back-btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

<h1>Seguidos</h1>

<?php if ($resultado->num_rows > 0): ?>
    <div class="user-list">
        <?php while ($seguidos = $resultado->fetch_assoc()): ?>
            <a href="perfil_usuario.php?id=<?php echo $seguidos['idusuario']; ?>" class="user-item">
                <img src="<?php echo htmlspecialchars($seguidos['imagen_perfil']); ?>" alt="Foto de perfil">
                <p>@<?php echo htmlspecialchars($seguidos['nombre_usuario']); ?></p>
            </a>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <p class="empty-msg">Este usuario no está siguiendo a nadie aún.</p>
<?php endif; ?>

<a class="back-btn" href="perfil_usuario.php">Volver al perfil</a>

</body>
</html>
