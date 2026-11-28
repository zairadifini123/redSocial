<?php
session_start();
if (!isset($_SESSION['idusuario'])) {
    header("Location: iniciosesion.html");
    exit;
}

include 'conexion.php';
if (!$conn) {
    die("Error de conexión: " . mysqli_connect_error());
}

$idusuario = $_SESSION['idusuario'];

// Obtener los datos del usuario
$sql = "SELECT nombre, apellido, nombre_usuario, email, imagen_perfil FROM usuarios WHERE idusuario = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

// Procesar formulario de edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar'])) {
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $nombre_usuario = trim($_POST['nombre_usuario']);
    $email = trim($_POST['email']);
    $nueva_contrasena = trim($_POST['nueva_contrasena']);
    $confirmar_contrasena = trim($_POST['confirmar_contrasena']);

    // Validar que las contraseñas coincidan
    if (!empty($nueva_contrasena) && $nueva_contrasena === $confirmar_contrasena) {
        $password_hash = password_hash($nueva_contrasena, PASSWORD_DEFAULT);
        $sql = "UPDATE usuarios SET nombre=?, apellido=?, nombre_usuario=?, email=?, contrasena=? WHERE idusuario=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $nombre, $apellido, $nombre_usuario, $email, $password_hash, $idusuario);
    } else {
        $sql = "UPDATE usuarios SET nombre=?, apellido=?, nombre_usuario=?, email=? WHERE idusuario=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $nombre, $apellido, $nombre_usuario, $email, $idusuario);
    }

    if ($stmt->execute()) {
        header("Location: perfil.php"); // Redirige después de actualizar
        exit;
    } else {
        echo "Error al actualizar el perfil.";
    }
}

// Procesar eliminación de cuenta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar'])) {
    $sql = "DELETE FROM usuarios WHERE idusuario=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idusuario);
    
    if ($stmt->execute()) {
        session_destroy();
        header("Location: iniciosesion.html");
        exit;
    } else {
        echo "Error al eliminar la cuenta.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Perfil</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; margin: 0; padding: 0; }
        
        /* Barra de navegación */
        .header {
            background-color: #2c3e50; /* Fondo oscuro */
            color: white;
            padding: 15px;
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        
        .header a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            background-color: transparent; /* Sin fondo celeste */
        }

        .header a:hover {
            background-color: transparent; /* Eliminar el cuadro celeste */
        }
        
        /* Formulario y botones */
        .form-container {
            margin-top: 50px;
            text-align: left;
            margin-left: 20px;
            width: 50%;
            margin: auto;
        }

        .form-container input {
            padding: 10px;
            width: 100%;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #bdc3c7;
        }

        .form-container button {
            padding: 10px 15px;
            color: white;
            border: none;
            border-radius: 5px;
            background-color: #3498db; /* Fondo del botón */
            cursor: pointer;
            width: 100%;
        }

        .form-container button:hover {
            background-color: #2980b9; /* Fondo cuando pasa el ratón */
        }

        .perfil-img {
            display: inline-block;
            margin-right: 20px;
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #2c3e50;
        }

        .perfil-options {
            display: inline-block;
            vertical-align: top;
        }

        .form-container button.eliminar {
            background-color: red; /* Botón para eliminar cuenta */
            width: auto;
            margin-top: 20px;
        }

        .form-container button.eliminar:hover {
            background-color: darkred;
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
            <img src="imagenes/lapiz.png" alt="Editar perfil" style="width: 40px; height: 40px;">
        </a>
        <a href="perfil.php">
            <img src="imagenes/usuario.png" alt="perfil" style="width: 40px; height: 40px;">
        </a>
        <a href="notificaciones.php">
            <img src="imagenes/campana.png" alt="notificaciones" style="width: 40px; height: 40px;">
        </a>
        <a href="enviar_mensaje.php">
            <img src="imagenes/sobre.png" alt="mensajes" style="width: 40px; height: 40px;">
        </a>
    </div>
</div>

    <div class="form-container">
        <h2>Editar Perfil</h2>

        <!-- Foto de perfil y botón para editar -->
        <div>
            <img src="<?= htmlspecialchars($usuario['imagen_perfil']) ?>" class="perfil-img" alt="Foto de perfil">
            <div class="perfil-options">
            <a href="editar_foto.php">
                <img src="imagenes/lapiz.png" alt="Editar Foto" style="width: 40px; height: 40px; border: none;">
            </a>
            </div>
        </div>

        <!-- Formulario para editar datos del usuario -->
        <form method="POST">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($usuario['nombre']) ?>" required>

            <label for="apellido">Apellido</label>
            <input type="text" id="apellido" name="apellido" value="<?= htmlspecialchars($usuario['apellido']) ?>" required>

            <label for="nombre_usuario">Nombre de usuario</label>
            <input type="text" id="nombre_usuario" name="nombre_usuario" value="<?= htmlspecialchars($usuario['nombre_usuario']) ?>" required>

            <label for="email">Correo electrónico</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($usuario['email']) ?>" required>

            <label for="nueva_contrasena">Nueva Contraseña</label>
            <input type="password" id="nueva_contrasena" name="nueva_contrasena" placeholder="Ingrese nueva contraseña">

            <label for="confirmar_contrasena">Confirmar Contraseña</label>
            <input type="password" id="confirmar_contrasena" name="confirmar_contrasena" placeholder="Confirme su nueva contraseña">

            <button type="submit" name="guardar">Guardar cambios</button>
        </form>

        <form method="POST">
            <button type="submit" name="eliminar" class="eliminar">Eliminar cuenta</button>
        </form>
    </div>
</body>
</html>
