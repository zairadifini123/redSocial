<?php
session_start();

// Deshabilitar la caché
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Iniciar almacenamiento en búfer de salida
ob_start();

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

// Obtener el ID del usuario desde la URL
$idusuario = isset($_GET['id']) ? (int) $_GET['id'] : $_SESSION['idusuario'];

// Obtener datos del usuario
$sql = "SELECT idusuario, nombre, apellido, nombre_usuario, imagen_perfil, estado 
        FROM usuarios WHERE idusuario = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows > 0) {
    $usuario = $resultado->fetch_assoc();
} else {
    echo "Usuario no encontrado.";
    exit;
}
$stmt->close();

// Obtener el número de seguidores
$sqlSeguidores = "SELECT COUNT(*) AS total_seguidores FROM seguidores WHERE idseguido = ?";
$stmt = $conexion->prepare($sqlSeguidores);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();
$seguidores = $resultado->fetch_assoc()['total_seguidores'] ?? 0;
$stmt->close();

// Obtener el número de seguidos
$sqlSeguidos = "SELECT COUNT(*) AS total_seguidos FROM seguidores WHERE idseguidor = ?";
$stmt = $conexion->prepare($sqlSeguidos);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();
$seguidos = $resultado->fetch_assoc()['total_seguidos'] ?? 0;
$stmt->close();

// Verificar si el usuario logueado sigue al usuario visualizado
$idusuario_logueado = $_SESSION['idusuario'];
$seguirTexto = "Seguir";

$sqlSeguir = "SELECT COUNT(*) AS ya_sigue FROM seguidores WHERE idseguidor = ? AND idseguido = ?";
$stmt = $conexion->prepare($sqlSeguir);
$stmt->bind_param("ii", $idusuario_logueado, $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();
$ya_sigue = $resultado->fetch_assoc()['ya_sigue'] ?? 0;

if ($ya_sigue > 0) {
    $seguirTexto = "Dejar de seguir";
}
$stmt->close();

// Obtener las publicaciones del usuario
$sqlPublicaciones = "SELECT idpublicacion, contenido, fecha_publicacion FROM publicaciones WHERE idusuario = ? ORDER BY fecha_publicacion DESC";
$stmt = $conexion->prepare($sqlPublicaciones);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();
$publicaciones = [];
while ($row = $resultado->fetch_assoc()) {
    // Obtener el número de "Me gusta" y si el usuario ya ha dado "Me gusta"
    $sqlMeGusta = "SELECT COUNT(*) AS total_me_gusta FROM me_gusta WHERE idpublicacion = ?";
    $stmt2 = $conexion->prepare($sqlMeGusta);
    $stmt2->bind_param("i", $row['idpublicacion']);
    $stmt2->execute();
    $resMeGusta = $stmt2->get_result();
    $row['me_gusta'] = $resMeGusta->fetch_assoc()['total_me_gusta'];
    $stmt2->close();
    // Obtener el número de comentarios para cada publicación
    $sqlComentarios = "SELECT COUNT(*) AS total_comentarios FROM comentarios WHERE idpublicacion = ?";
    $stmt4 = $conexion->prepare($sqlComentarios);
    $stmt4->bind_param("i", $row['idpublicacion']);
    $stmt4->execute();
    $resComentarios = $stmt4->get_result();
    $row['comentarios'] = $resComentarios->fetch_assoc()['total_comentarios'];
    $stmt4->close();


    // Verificar si el usuario actual ha dado "Me gusta"
    $sqlUsuarioLike = "SELECT COUNT(*) AS usuario_like FROM me_gusta WHERE idusuario = ? AND idpublicacion = ?";
    $stmt3 = $conexion->prepare($sqlUsuarioLike);
    $stmt3->bind_param("ii", $idusuario_logueado, $row['idpublicacion']);
    $stmt3->execute();
    $resUsuarioLike = $stmt3->get_result();
    $row['usuario_like'] = $resUsuarioLike->fetch_assoc()['usuario_like'];
    $stmt3->close();

    $publicaciones[] = $row;
}
$stmt->close();

// Cerrar la conexión
$conexion->close();

// Terminar el almacenamiento en búfer y enviar el contenido
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil - Red Social</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
        }
        .container {
            width: 100%;
            min-height: 100vh;
            background-color: #ffffff;
            padding: 20px;
            box-sizing: border-box;
        }
        .header {
            background-color: #2c3e50;
            color: white;
            padding: 10px;
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        .header .nav a {
            color: white;
            text-decoration: none;
            margin: 0 10px;
            display: inline-block;
        }
        .header .nav img {
            width: 40px;
            height: 40px;
        }
        .profile-header {
            display: flex;
            justify-content: left;
            align-items: center;
            margin-bottom: 20px;
        }
        .profile-header img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin-right: 20px;
        }
        .profile-info {
            text-align: left;
            margin: 10px;
        }
        .profile-name {
            font-size: 35px;
            font-weight: bold;
            margin: 0px;
        }
        .username {
            font-weight: bold;
            font-size: 18px;
            margin: 0px;
            padding-bottom: 5px;
            color: #2c3e50;
            text-decoration: none;
        }
        .stats {
            display: flex;
            gap: 20px; /* Espacio entre seguidores y seguidos */
            align-items: center;
            margin-top: 10px;
        }

        .stat {
            display: flex;
            flex-direction: row;
            justify-content: center;
            align-items: center;
        }

        .stat p {
            margin: 0;
            font-size: 18px;
            font-weight: bold;
            color: black;
            text-align: center;
        }

        .stat-btn {
            text-decoration: none;
            color: black;
        }

        .follow-button {
            background-color: #3498db;
            color: black;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 16px;
            margin-top: 10px;
            display: inline-block;
            text-align: center;
            transition: background-color 0.3s;
        }
        .follow-button:hover {
            background-color: #2980b9;
        }
        .publicaciones {
            margin-top: 20px;
        }
        .publicacion {
            background-color: #fff;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid #ddd;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .publicacion:hover {
            transform: translateY(-5px);
            box-shadow: 0px 10px 20px rgba(0, 0, 0, 0.15);
        }
        .publicacion .fecha {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 10px;
        }
        .botones {
            margin-top: 10px;
            display: flex;
            gap: 20px;
            align-items: center;
        }
        .me-gusta-button {
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: background-color 0.3s;
        }
        .me-gusta-button.active {
            background-color: #ff0000;
        }
        a.stat-btn {
            text-decoration: none;
        }

    </style>
</head>
<body>
<div class="header">
    <div class="nav">
        <a href="inicio.php">
            <img src="imagenes/casa.png" alt="Inicio">
        </a>
        <a href="buscar.php">
            <img src="imagenes/lupa.png" alt="Buscar">
        </a>
        <a href="editar_perfil.php">
            <img src="imagenes/lapiz.png" alt="Editar Perfil">
        </a>
        <a href="perfil.php">
            <img src="imagenes/usuario.png" alt="Perfil">
        </a>
        <a href="notificaciones.php">
            <img src="imagenes/campana.png" alt="notificaciones">
        </a>
        <a href="enviar_mensaje.php">
            <img src="imagenes/sobre.png" alt="mensajes">
        </a>
    </div>
</div>

<div class="container">
    <div class="profile-header">
        <img src="<?php echo !empty($usuario['imagen_perfil']) ? $usuario['imagen_perfil'] : 'imagenes/default-profile.png'; ?>" alt="Imagen de Perfil">
        <div class="profile-info">
            <h1 class="profile-name"><?php echo $usuario['nombre'] . ' ' . $usuario['apellido']; ?></h1>
            <a href="perfil.php?id=<?php echo $idusuario; ?>" class="username">@<?php echo $usuario['nombre_usuario'] ?? 'Nombre no disponible'; ?></a>
            <div class="stats">
                <div class="stat">
                    <a href="seguidores_usuario.php?id=<?php echo $idusuario; ?>" class="stat-btn">
                        <p><strong><?php echo $seguidores; ?></strong> Seguidores</p>
                    </a>
                </div>
                <div class="stat">
                    <a href="seguidos_usuarios.php?id=<?php echo $idusuario; ?>" class="stat-btn">
                        <p><strong><?php echo $seguidos; ?></strong> Siguiendo</p>
                    </a>
                </div>
            </div>

            <a href="seguir.php?id=<?php echo $idusuario; ?>" class="follow-button"><?php echo $seguirTexto; ?></a>
        </div>
    </div>

    <?php foreach ($publicaciones as $publicacion): ?>
    <div class="publicacion">
        <div class="publicacion-header" style="display: flex; align-items: center;">
            <img src="<?php echo $usuario['imagen_perfil']; ?>" alt="Foto de perfil" style="width: 50px; height: 50px; border-radius: 50%; margin-right: 10px;">
            <p class="username" style="margin: 0;">@<?php echo htmlspecialchars($usuario['nombre_usuario'] ?? 'Usuario'); ?></p>
        </div>
        
        <p><?php echo htmlspecialchars($publicacion['contenido']); ?></p>
        <div class="fecha"><?php echo $publicacion['fecha_publicacion']; ?></div>

        <div class="botones">
            <!-- Botón de "Me gusta" -->
            <button 
                class="me-gusta-button <?php echo $publicacion['usuario_like'] ? 'active' : ''; ?>" 
                onclick="darMeGusta(<?php echo $publicacion['idpublicacion']; ?>, this)">
                <img src="imagenes/like.png" alt="Me gusta" style="width: 25px; height: 25px;">
            </button>
            <span id="like-count-<?php echo $publicacion['idpublicacion']; ?>" class="like-count"><?php echo $publicacion['me_gusta']; ?></span>

            <!-- Botón de "Comentar" -->
            <form method="POST" action="usuario_subir_comentarios.php?idpublicacion=<?php echo $publicacion['idpublicacion']; ?>" enctype="multipart/form-data">
                <input type="hidden" name="idpublicacion" value="<?php echo $publicacion['idpublicacion']; ?>">
                <button type="submit" class="me-gusta-button">
                    <img src="imagenes/comentario.png" alt="Comentar" style="width: 25px; height: 25px;">
                </button>
            </form>
            <span id="comment-count-<?php echo $publicacion['idpublicacion']; ?>" class="comment-count"><?php echo $publicacion['comentarios']; ?></span>
        </div>

    </div>
    <?php endforeach; ?>
</div>

<script>
function darMeGusta(idpublicacion, boton) {
    fetch('dar_me_gusta.php?idpublicacion=' + idpublicacion)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const contador = document.getElementById('like-count-' + idpublicacion);
                contador.textContent = data.new_count;

                // Cambiar color del botón
                if (data.action === 'added') {
                    boton.classList.add('active');
                } else {
                    boton.classList.remove('active');
                }
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error en la solicitud:', error);
            alert('Ocurrió un error. Intenta de nuevo.');
        });
}
</script>
</body>
</html>
