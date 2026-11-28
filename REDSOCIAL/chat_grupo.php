<?php
session_start();
if (!isset($_SESSION['idusuario'])) {
    die("Acceso denegado.");
}

$idusuario = $_SESSION['idusuario'];
$conexion = new mysqli("localhost", "root", "", "redsocial");

if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

// Verificar si se está creando un grupo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['usuarios'])) {
    $usuariosSeleccionados = $_POST['usuarios'];
    $nombreGrupo = "Grupo de " . count($usuariosSeleccionados) . " personas";

    // Crear el grupo
    $sqlCrearGrupo = "INSERT INTO grupos (nombre) VALUES (?)";
    $stmtGrupo = $conexion->prepare($sqlCrearGrupo);
    $stmtGrupo->bind_param("s", $nombreGrupo);
    $stmtGrupo->execute();
    $idGrupo = $stmtGrupo->insert_id;
    $stmtGrupo->close();

    // Agregar usuarios al grupo
    $sqlAgregarMiembro = "INSERT INTO miembros_grupo (idgrupo, idusuario) VALUES (?, ?)";
    $stmtMiembro = $conexion->prepare($sqlAgregarMiembro);

    foreach ($usuariosSeleccionados as $usuario) {
        $stmtMiembro->bind_param("ii", $idGrupo, $usuario);
        $stmtMiembro->execute();
    }
    // Agregar al creador al grupo
    $stmtMiembro->bind_param("ii", $idGrupo, $idusuario);
    $stmtMiembro->execute();
    $stmtMiembro->close();

    // Redirigir al chat del grupo
    header("Location: chat_grupo.php?idgrupo=$idGrupo");
    exit;
}

// Obtener los grupos donde está el usuario
$idGrupo = isset($_GET['idgrupo']) ? (int)$_GET['idgrupo'] : null;

if ($idGrupo) {
    // Obtener información del grupo
    $sqlGrupo = "SELECT nombre FROM grupos WHERE idgrupo = ?";
    $stmtGrupo = $conexion->prepare($sqlGrupo);
    $stmtGrupo->bind_param("i", $idGrupo);
    $stmtGrupo->execute();
    $resultadoGrupo = $stmtGrupo->get_result();
    $grupoInfo = $resultadoGrupo->fetch_assoc();
    $stmtGrupo->close();

    if (!$grupoInfo) {
        die("El grupo no existe.");
    }

    // Obtener mensajes del grupo
    $sqlMensajes = "
        SELECT mg.idmensaje, mg.idremitente, mg.mensaje, mg.fecha_envio, u.nombre AS nombre_remitente
        FROM mensajes_grupo mg
        JOIN usuarios u ON mg.idremitente = u.idusuario
        WHERE mg.idgrupo = ?
        ORDER BY mg.fecha_envio ASC"; // Cambié DESC a ASC

    $stmtMensajes = $conexion->prepare($sqlMensajes);
    $stmtMensajes->bind_param("i", $idGrupo);
    $stmtMensajes->execute();
    $resultadoMensajes = $stmtMensajes->get_result();
    $mensajes = $resultadoMensajes->fetch_all(MYSQLI_ASSOC);
    $stmtMensajes->close();

    // Enviar mensaje al grupo
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mensaje'])) {
        $mensaje = trim($_POST['mensaje']);
        $imagen = $_FILES['imagen']['name'] ?? '';

        if (!empty($imagen)) {
            $ruta = 'uploads/' . basename($imagen);
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta)) {
                $mensaje = "<img src='$ruta' alt='Imagen enviada' class='mensaje-imagen'>";
            }
        }

        if (!empty($mensaje) || !empty($imagen)) {
            $sqlEnviar = "INSERT INTO mensajes_grupo (idgrupo, idremitente, mensaje) VALUES (?, ?, ?)";
            $stmtEnviar = $conexion->prepare($sqlEnviar);
            $stmtEnviar->bind_param("iis", $idGrupo, $idusuario, $mensaje);
            $stmtEnviar->execute();
            $stmtEnviar->close();
            header("Location: chat_grupo.php?idgrupo=$idGrupo");
            exit;
        }
    }
} else {
    // Mostrar la lista de usuarios para crear un grupo
    $sql = "SELECT u.idusuario, u.nombre, u.apellido, IFNULL(u.imagen_perfil, 'imagenes/default-profile.png') AS imagen_perfil 
            FROM seguidores s 
            JOIN usuarios u ON s.idseguido = u.idusuario 
            WHERE s.idseguidor = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $idusuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $usuariosSeguidos = $resultado->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat de Grupo</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f0f2f5;
        }

        .chat-wrapper {
            display: flex;
            align-items: flex-start;
            flex-direction: column;
        }

        .go-to-send-message {
            margin-left: 0;
            padding: 10px 15px;
            background-color: transparent;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
        }

        .go-to-send-message img {
            width: 20px;
            height: 20px;
            margin-right: 10px;
        }

        .chat-container {
            width: 300px;
            height: 500px;
            border: 1px solid #ccc;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background-color: #fff;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
        }

        .chat-header {
            background-color: #007bff;
            color: #fff;
            padding: 15px;
            text-align: center;
            font-weight: bold;
            position: relative;
        }

        .add-member-button {
            position: absolute;
            top: 15px;
            right: 15px;
            background-color: #007bff;
            color: white;
            font-size: 20px;
            border: none;
            padding: 5px 10px;
            border-radius: 50%;
            cursor: pointer;
            font-weight: bold;
        }

        .add-member-button:hover {
            background-color: #0056b3;
        }

        .dropdown {
            position: absolute;
            top: 15px;
            left: 15px;  /* Cambié el right por left */
        }

        .dropdown-button {
            background-color: #007bff;
            color: white;
            padding: 0px 15px;
            border: none;
            cursor: pointer;
            font-weight: bold;
            border-radius: 5px;
            font-size: 20px;  /* Cambié para dar estilo de tres puntos */
        }

        .dropdown-button:hover {
            background-color: #0056b3;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #f9f9f9;
            min-width: 160px;
            box-shadow: 0px 8px 16px rgba(0, 0, 0, 0.2);
            z-index: 1;
            border-radius: 5px;
        }

        .dropdown-content a {
            color: black;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
        }

        .dropdown-content a:hover {
            background-color: #ddd;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        .chat-messages {
            flex: 1;
            padding: 10px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .message {
            max-width: 70%;
            margin: 5px;
            padding: 8px 12px;
            border-radius: 15px;
            word-wrap: break-word;
        }

        .my-message {
            align-self: flex-end;
            background-color: #dcf8c6;
        }

        .other-message {
            align-self: flex-start;
            background-color: #e5e5e5;
        }

        .chat-input {
            position: relative;
            display: flex;
            border-top: 1px solid #ccc;
            padding: 10px;
            background-color: #fff;
            align-items: center;
            flex-direction: row;
        }

        .chat-input textarea {
            flex: 1;
            resize: none;
            padding: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
            height: 40px;
            margin-left: 10px;
            width: 100%;
        }

        .chat-input button {
            margin-right: 10px;
            padding: 5px 10px;
            border: none;
            background-color: #007bff;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }

        .chat-input button:hover {
            background-color: #0056b3;
        }

        .attach-btn {
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 20px;
            margin-left: 10px;
        }

        .mensaje-imagen {
            display: block;
            margin: 5px auto;
            max-width: 80%;
            height: auto;
            border-radius: 10px;
        }

        .image-preview {
            max-width: 100%;
            max-height: 200px;
            margin-top: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            object-fit: cover;
        }
    </style>
</head>
<body>

<?php if ($idGrupo): ?>
    <div class="chat-wrapper">
        <a href="enviar_mensaje.php" class="go-to-send-message">
            <img src="imagenes/flecha.png" alt="icon"> <!-- Aquí pones la ruta de la imagen -->
        </a>

        <div class="chat-container">
            <div class="chat-header"><?= htmlspecialchars($grupoInfo['nombre']) ?>
                <!-- Agregar el botón "+" para añadir miembros -->
                <button class="add-member-button" onclick="window.location.href='agregar_miembros.php?idgrupo=<?= $idGrupo ?>'">+</button>
                <!-- Dropdown button -->
                <div class="dropdown">
                    <button class="dropdown-button">...</button> <!-- Cambié el texto a tres puntos -->
                    <div class="dropdown-content">
                        <a href="editar_grupo.php?idgrupo=<?= $idGrupo ?>">Editar grupo</a>
                        <a href="salir_grupo.php?idgrupo=<?= $idGrupo ?>">Salir del grupo</a>
                        <a href="info_grupo.php?idgrupo=<?= $idGrupo ?>">Info</a>
                    </div>
                </div>
            </div>
            <div class="chat-messages" id="chatMessages">
                <?php foreach ($mensajes as $mensaje): ?>
                    <div class="message <?= $mensaje['idremitente'] == $idusuario ? 'my-message' : 'other-message'; ?>">
                        <span class="username"><?= htmlspecialchars($mensaje['nombre_remitente']) ?>:</span>
                        <span><?= nl2br($mensaje['mensaje']) ?></span>
                        <div class="message-time"><?= date('H:i', strtotime($mensaje['fecha_envio'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <form action="chat_grupo.php?idgrupo=<?= $idGrupo ?>" method="post" enctype="multipart/form-data">
                <div class="chat-input">
                    <button type="submit">Enviar</button>
                    <textarea name="mensaje" placeholder="Escribe tu mensaje..."></textarea>
                    <button type="button" class="attach-btn" onclick="document.getElementById('fileInput').click()">📎</button>
                    <input type="file" id="fileInput" name="imagen" style="display: none;" onchange="previewImage(event)" />
                </div>
                <div id="imagePreviewContainer">
                    <img id="imagePreview" class="image-preview" style="display:none;" />
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <p>Selecciona usuarios para crear un grupo.</p>
<?php endif; ?>

<script>
    // Función para mostrar la vista previa de la imagen seleccionada
    function previewImage(event) {
        const file = event.target.files[0];
        const preview = document.getElementById('imagePreview');
        
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';  // Muestra la imagen previa
            };
            reader.readAsDataURL(file);
        } else {
            preview.style.display = 'none';  // Oculta la vista previa si no hay archivo
        }
    }

    // Desplazar al último mensaje al cargar la página
    window.onload = function() {
        const chatMessages = document.getElementById('chatMessages');
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };
</script>

</body>
</html>
