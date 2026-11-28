<?php
// Iniciar sesión para obtener el ID del usuario logueado
session_start();
if (!isset($_SESSION['idusuario'])) {
    die("Acceso denegado. Debes iniciar sesión.");
}
$idusuario = $_SESSION['idusuario'];

// Conexión a la base de datos
$servidor = "localhost";
$usuario = "root";
$contraseña_db = "";
$baseDeDatos = "redsocial";

$conexion = new mysqli($servidor, $usuario, $contraseña_db, $baseDeDatos);
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

$usuarioDestino = isset($_GET['idusuario']) ? (int)$_GET['idusuario'] : null;
if ($usuarioDestino === null) {
    die("Usuario no válido");
}

// Obtener nombre y apellido del usuario destino
$sqlNombre = "SELECT nombre, apellido FROM usuarios WHERE idusuario = ?";
$stmtNombre = $conexion->prepare($sqlNombre);
$stmtNombre->bind_param("i", $usuarioDestino);
$stmtNombre->execute();
$resultNombre = $stmtNombre->get_result();
$usuarioInfo = $resultNombre->fetch_assoc();
$stmtNombre->close();

// Verificar si se recuperó un usuario
if (!$usuarioInfo) {
    die("No se encontró al usuario destino.");
}

// Obtener mensajes entre los usuarios
$sqlMensajes = "
    SELECT m.idmensaje, m.idremitente, m.iddestinatario, m.mensaje, m.fecha_envio, m.leido, u.nombre AS nombre_remitente
    FROM mensajes m
    JOIN usuarios u ON m.idremitente = u.idusuario
    WHERE (m.idremitente = ? AND m.iddestinatario = ?)
       OR (m.idremitente = ? AND m.iddestinatario = ?)
    ORDER BY m.fecha_envio ASC";

$stmt = $conexion->prepare($sqlMensajes);
$stmt->bind_param("iiii", $idusuario, $usuarioDestino, $usuarioDestino, $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();
$mensajes = $resultado->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ** Revisar si el usuario es el destinatario **
// Marcar los mensajes como leídos si el usuario es el destinatario
if ($idusuario == $usuarioDestino) {
    $sqlActualizar = "UPDATE mensajes SET leido = 1 WHERE iddestinatario = ? AND idremitente = ? AND leido = 0";
    $stmtActualizar = $conexion->prepare($sqlActualizar);
    $stmtActualizar->bind_param("ii", $idusuario, $usuarioDestino);
    $stmtActualizar->execute();
    $stmtActualizar->close();
}

// Enviar mensaje o imagen
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mensaje = trim($_POST['mensaje']);
    $imagen = $_FILES['imagen']['name'] ?? '';

    // Si hay una imagen, subirla y añadirla al mensaje
    if (!empty($imagen)) {
        $ruta = 'uploads/' . basename($imagen);
        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta)) {
            $mensaje = "<img src='$ruta' alt='Imagen enviada' class='mensaje-imagen'>";
        }
    }

    // Si el mensaje o la imagen no están vacíos, enviarlos
    if (!empty($mensaje) || !empty($imagen)) {
        $sqlEnviar = "INSERT INTO mensajes (idremitente, iddestinatario, mensaje) VALUES (?, ?, ?)";
        $stmtEnviar = $conexion->prepare($sqlEnviar);
        $stmtEnviar->bind_param("iis", $idusuario, $usuarioDestino, $mensaje);
        $stmtEnviar->execute();
        $stmtEnviar->close();
        header("Location: chat.php?idusuario=$usuarioDestino");
        exit;
    }
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat con <?php echo htmlspecialchars($usuarioInfo['nombre'] . ' ' . $usuarioInfo['apellido']); ?></title>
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
            flex-direction: column; /* Para colocar el botón arriba */
        }

        .go-to-send-message {
            margin-left: 0; /* Alineado a la izquierda */
            padding: 10px 15px;
            background-color: transparent;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
        }

        .go-to-send-message img {
            width: 20px; /* Ajusta el tamaño de la imagen */
            height: 20px;
            margin-right: 10px; /* Espacio entre la imagen y el texto */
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
            flex-direction: column;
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
            margin-left: 10px;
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
        }

        .mensaje-imagen {
            display: block;
            max-width: 100%;
            height: auto;
            margin: 0 auto; /* Centra la imagen */
            max-height: 200px;
        }
    </style>
</head>
<body>

<div class="chat-wrapper">
    <!-- Botón para ir a la página de enviar mensaje con una imagen en lugar de texto -->
    <a href="enviar_mensaje.php" class="go-to-send-message">
        <img src="imagenes/sobre.png" alt="Ir a enviar mensaje"> Volver
    </a>

    

    <div class="chat-container">
        <div class="chat-header">
            Chat con <?php echo htmlspecialchars($usuarioInfo['nombre'] . ' ' . $usuarioInfo['apellido']); ?>
        </div>

        <div class="chat-messages" id="chatMessages">
            <?php foreach ($mensajes as $mensaje): ?>
                <div class="message <?php echo $mensaje['idremitente'] == $idusuario ? 'my-message' : 'other-message'; ?>">
                    <strong><?php echo htmlspecialchars($mensaje['nombre_remitente']); ?>:</strong><br>
                    <?php echo nl2br($mensaje['mensaje']); ?><br>
                    <small><?php echo $mensaje['fecha_envio']; ?></small>
                    
                    <!-- Mostrar las tildes en celeste si el mensaje ha sido leído -->
                    <?php if ($mensaje['leido'] == 1 && $mensaje['iddestinatario'] == $idusuario): ?>
                        <span style="color: #4CAF50;">&#10003;&#10003;</span> <!-- Tildes en celeste -->
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="chat-input">
            <form action="chat.php?idusuario=<?php echo $usuarioDestino; ?>" method="post" enctype="multipart/form-data" style="width: 100%; display: flex;">
                <button type="button" class="attach-btn" onclick="document.getElementById('imagen').click();">📎</button>
                <input type="file" name="imagen" id="imagen" style="display: none;" accept="image/*" onchange="showImage(event)">
                <div id="imagePreviewContainer"></div> <!-- Contenedor para la imagen -->
                <textarea name="mensaje" placeholder="Escribe tu mensaje..."></textarea>
                <button type="submit">Enviar</button>
            </form>

        </div>
    </div>
</div>

<script>
    // Desplazar al último mensaje después de cargar la página
    window.onload = function() {
        const chatMessages = document.getElementById('chatMessages');
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    // Mostrar la imagen seleccionada en el área de texto
    function showImage(event) {
        const container = document.getElementById('imagePreviewContainer');
        const reader = new FileReader();
        reader.onload = function () {
            container.innerHTML = '<img src="' + reader.result + '" class="mensaje-imagen">';
        };
        reader.readAsDataURL(event.target.files[0]);
    }
</script>

</body>
</html>
