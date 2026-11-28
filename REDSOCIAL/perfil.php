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

// Obtener el ID del usuario
$idusuario = $_SESSION['idusuario'];

// Obtener datos del usuario
$sql = "SELECT nombre, apellido, nombre_usuario, IFNULL(imagen_perfil, 'imagenes/default-profile.png') AS imagen_perfil FROM usuarios WHERE idusuario = ?";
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
$seguidores = ($resultado->num_rows > 0) ? $resultado->fetch_assoc()['total_seguidores'] : 0;
$stmt->close();

// Obtener el número de seguidos
$sqlSeguidos = "SELECT COUNT(*) AS total_seguidos FROM seguidores WHERE idseguidor = ?";
$stmt = $conexion->prepare($sqlSeguidos);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();
$seguidos = ($resultado->num_rows > 0) ? $resultado->fetch_assoc()['total_seguidos'] : 0;
$stmt->close();

// Obtener las publicaciones del usuario con nombre de usuario
// Obtener las publicaciones del usuario con nombre de usuario, incluyendo contadores
// Obtener las publicaciones del usuario con nombre de usuario, incluyendo contadores
$sqlPublicaciones = "
    SELECT 
        p.idpublicacion, 
        p.contenido, 
        p.fecha_publicacion, 
        u.nombre_usuario,
        (SELECT COUNT(*) FROM me_gusta WHERE idpublicacion = p.idpublicacion) AS total_likes,
        (SELECT COUNT(*) FROM comentarios WHERE idpublicacion = p.idpublicacion) AS total_comments
    FROM publicaciones p
    JOIN usuarios u ON p.idusuario = u.idusuario
    WHERE p.idusuario = ?
    ORDER BY p.fecha_publicacion DESC";
$stmt = $conexion->prepare($sqlPublicaciones);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();

// Crear un arreglo para las publicaciones
$publicaciones = [];
while ($row = $resultado->fetch_assoc()) {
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
        /* Mantén los estilos existentes... */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: white;
        }
        .container {
            width: 100%;
            min-height: 100vh;
            background-color: white;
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
            margin: 0;
        }
        .header .nav {
            display: flex;
            justify-content: space-between;
            width: 100%;
            max-width: 250px;
            gap: 10px;
        }

        .profile-header {
            display: flex;
            justify-content: left;
            align-items: center;
            margin-bottom: 0px;
        }

        .profile-info {
            text-align: left;
            margin: 30px;
            margin-right: 30px;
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
            width: 100%;
            display: inline-block;
            color: #2c3e50;
            text-decoration: none;
        }

        .stats {
            display: flex;
            gap: 150px;
            align-items: center;
            margin: 0;
        }
        .stat {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .stat p {
            margin: 5px;
            font-size: 20px;
            font-weight: bold;
            color: black;
        }

        .stat p a {
            text-decoration: none;
            color: black;
            margin: 5px;
        }

        .logout-button {
            margin-top: 10px;
            padding: 10px 80px;
            background-color: #e74c3c;
            color: black;
            text-decoration: none;
            border-radius: 5px;
            font-size: 16px;
            display: inline-block;
            transition: background-color 0.3s;
            margin: 20px
        }
        .logout-button:hover {
            background-color:#ed0707
        }
        .posts {
            margin-top: 20px;
        }
        
        .post {
            background-color: #fff;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid #ddd;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .post:hover {
            box-shadow: 0px 10px 20px rgba(0, 0, 0, 0.2); /* Sombra más fuerte al pasar el cursor */
            transform: translateY(-5px); /* Opcional: eleva un poco el cuadro al pasar el cursor */
        }

        .post .post-header {
            display: flex;
            align-items: center;
        }
        .post .post-header img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 10px;
        }
        .post .username {
            font-weight: bold;
            font-size: 18px;
            margin: 0;
            padding-bottom: 5px;
            width: 100%;
            display: inline-block;
            color: #2c3e50;
            text-decoration: none;
        }
        .post .fecha {
            font-size: 12px;
            color: #7f8c8d;

        }
        .post-image img {
            max-width: 100%; /* Asegura que la imagen no sobrepasará el ancho de la pantalla */
            height: auto; /* Mantiene la proporción original de la imagen */
            display: block;
            margin: 0 auto; /* Centra la imagen */
        }

        .add-post-link {
            font-size: 24px;
            color: #3498db;
            text-decoration: none;
        }

        /* Estilos para el contador */
        .post-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .action-btn img {
            width: 40px;
            height: 40px;
        }

        .action-btn span {
            font-size: 12px;
            color: #555;
        }

    /* Estilos del botón desplegable */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropbtn {
            background-color: transparent;
            border: none;
            color: black;
            font-size: 30px;
            cursor: pointer;
            padding: 5px;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            left: -170px;
            top: 20px;
            background-color: #f9f9f9;
            min-width: 160px;
            box-shadow: 0px 8px 16px rgba(0, 0, 0, 0.2);
            z-index: 1;
            border-radius: 5px;
        }

    /* Mostrar el menú desplegable cuando se pasa el ratón */
        .dropdown:hover .dropdown-content {
            display: block;
        }

        .dropdown-content a {
            color: black;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            border-bottom: 1px solid #ddd;
        }

        .dropdown-content a:hover {
            background-color: #f1f1f1;
        }

    /* Mejorar el aspecto del botón y hacer más claro que es interactivo */
        .dropbtn:hover {
            color: #3498db; /* Color de texto cuando pasa el ratón */
        }

        .dropdown-content a:last-child {
            border-bottom: none;
        }
        .post-content {
            white-space: pre-wrap; /* Permite saltos de línea y que el texto se ajuste */
            word-wrap: break-word; /* Rompe palabras largas si es necesario */
            font-size: 16px;
            line-height: 1.5;
            color: #2c3e50;
            margin-top: 10px;
        }
    </style>
</head>
<body>
<div class="header">
    <div class="nav">
        <a href="inicio.php">
            <img src="imagenes/casa.png" alt="Inicio" style="width: 40px; height: 40px;">
        </a>
        <a href="buscar.php">
            <img src="imagenes/lupa.png" alt="Buscar" style="width: 40px; height: 40px;">
        </a>
        <a href="editar_perfil.php">
            <img src="imagenes/lapiz.png" alt="Editar Perfil" style="width: 40px; height: 40px;">
        </a>
        <a href="perfil.php">
            <img src="imagenes/usuario.png" alt="Perfil" style="width: 40px; height: 40px;">
        </a>
        <a href="notificaciones.php">
            <img src="imagenes/campana.png" alt="Notificaciones">
        </a>
        <a href="enviar_mensaje.php">
            <img src="imagenes/sobre.png" alt="Mensajes">
        </a>
    </div>
</div>

<div class="profile-header">
    <div class="profile-info" style="display: flex; align-items: center;">
        <div style="position: relative; display: inline-block;">
            <img src="<?php echo $usuario['imagen_perfil']; ?>" alt="Foto de perfil" style="width: 100px; height: 100px; border-radius: 50%; margin-right: 20px;">
            <a href="editar_foto.php" style="position: absolute; bottom: 5px; right: 5px;">
                <img src="imagenes/lapiz.png" alt="Editar foto" style="width: 25px; height: 25px;">
            </a>
        </div>
        <div>
            <p class="profile-name"><?php echo $usuario['nombre'] . " " . $usuario['apellido']; ?></p>
            <p class="username">@<?php echo $usuario['nombre_usuario']; ?></p>
        </div>
    </div>
    <!-- Cambié la posición de .stats para que esté debajo de la información del perfil -->
    <div class="stats">
        <div class="stat">
            <p><a href="seguidores.php"><?php echo $seguidores; ?></a></p>
            <p>Seguidores</p>
        </div>
        <div class="stat">
            <p><a href="seguidos.php"><?php echo $seguidos; ?></a></p>
            <p>Seguidos</p>
        </div>
    </div>
</div>


<a href="cerrarsesion.php" class="logout-button">Cerrar sesión</a>

<div style="margin-top: 15px;">
    <a href="publicaciones.php" style="text-decoration: none;">
        <img src="imagenes/mas.png" alt="Agregar publicación" style="width: 50px; height: 50px; display: block; margin: 10px auto;">
    </a>
</div>

<?php foreach ($publicaciones as $publicacion): ?>
    <div class="post">
        <div class="post-header" style="display: flex; align-items: center;">
            <img src="<?php echo $usuario['imagen_perfil']; ?>" alt="Foto de perfil" style="width: 50px; height: 50px; border-radius: 50%; margin-right: 10px;">
            <p class="username" style="margin: 0;">@<?php echo htmlspecialchars($publicacion['nombre_usuario']); ?></p>
            
            <!-- Botón desplegable restaurado -->
            <div class="dropdown" style="margin-left: auto; position: relative;">
                <button class="dropbtn">⋮</button>
                <div class="dropdown-content">
                    <a href="editar.php?editar=<?php echo $publicacion['idpublicacion']; ?>">Editar</a>
                    <a href="eliminar.php?eliminar=<?php echo $publicacion['idpublicacion']; ?>">Eliminar</a>
                </div>
            </div>
        </div>
        
        <p class="post-content"><?php echo nl2br(htmlspecialchars($publicacion['contenido'])); ?></p>
        <div class="fecha"><?php echo $publicacion['fecha_publicacion']; ?></div>

        <!-- Verificar si hay imágenes adjuntas a la publicación -->
        <?php if (isset($publicacion['imagen']) && !empty($publicacion['imagen'])): ?>
            <div class="post-image" style="text-align: center; margin-top: 10px;">
                <img src="<?php echo $publicacion['imagen']; ?>" alt="Imagen de publicación" style="max-width: 100%; height: auto; display: block; margin: 0 auto;">
            </div>
        <?php endif; ?>

        <!-- Botones con contador dinámico debajo de la publicación -->
        <div class="post-actions">
            <div class="action-btn" id="like-<?php echo $publicacion['idpublicacion']; ?>">
                <a href="#" onclick="incrementLikes(<?php echo $publicacion['idpublicacion']; ?>)">
                    <img src="imagenes/like.png" alt="me gustas" class="icono-color">
                </a>
                <span id="likes-count-<?php echo $publicacion['idpublicacion']; ?>"><?php echo $publicacion['total_likes']; ?></span>
            </div>

            <div class="action-btn" id="comment-<?php echo $publicacion['idpublicacion']; ?>">
                <a href="subir_comentarios.php?idpublicacion=<?php echo $publicacion['idpublicacion']; ?>">
                    <img src="imagenes/comentario.png" alt="comentarios" class="icono-color">
                </a>
                <span id="comments-count-<?php echo $publicacion['idpublicacion']; ?>"><?php echo $publicacion['total_comments']; ?></span>
            </div>
        </div>
    </div>
<?php endforeach; ?>

</body>
</html>

<script>
    // Función para incrementar el contador de "Me gusta"
    // Función para incrementar el contador de "Me gusta"
    function incrementLikes(publicacionId) {
    var likesCountElement = document.getElementById('likes-count-' + publicacionId);

    // Hacer la solicitud AJAX para alternar el "Me gusta"
    var xhr = new XMLHttpRequest();
    xhr.open("POST", "me_gusta.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.onload = function () {
        if (xhr.status === 200) {
            var response = JSON.parse(xhr.responseText);
            if (response.success) {
                // Actualizar el contador
                likesCountElement.innerHTML = response.likes;

                // Mostrar mensaje correspondiente
                alert(response.message);
            } else {
                alert(response.error);
            }
        }
    };
    xhr.send("idpublicacion=" + publicacionId);
}

    // Función para incrementar el contador de "Comentarios"
    function incrementComments(publicacionId) {
        var commentsCountElement = document.getElementById('comments-count-' + publicacionId);
        var currentComments = parseInt(commentsCountElement.innerHTML);
        commentsCountElement.innerHTML = currentComments + 1;
    }
    
    document.addEventListener('DOMContentLoaded', function() {
    // Obtén todos los botones con la clase dropbtn
        const dropdownButtons = document.querySelectorAll('.dropbtn');
    
        dropdownButtons.forEach(function(button) {
            button.addEventListener('click', function(event) {
            // Prevenir que el clic propague y cierre otras opciones de menú
                event.stopPropagation();
            
                const dropdownContent = button.nextElementSibling;
            
            // Alternar la visibilidad del menú
                dropdownContent.style.display = dropdownContent.style.display === 'block' ? 'none' : 'block';
            });
        });
    
    // Si se hace clic fuera del menú, lo cerramos
        document.addEventListener('click', function() {
            const dropdownContents = document.querySelectorAll('.dropdown-content');
            dropdownContents.forEach(function(content) {
                content.style.display = 'none';
            });
        });
    });

</script>