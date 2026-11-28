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

// Verificar conexión
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

$idusuario = $_SESSION['idusuario'];

// Verificar si la publicación existe y pertenece al usuario
if (isset($_GET['editar']) && ctype_digit($_GET['editar'])) { 
    $idpublicacion = (int) $_GET['editar'];


    $sql = "SELECT contenido FROM publicaciones WHERE idpublicacion = ? AND idusuario = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $idpublicacion, $idusuario);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $publicacion = $resultado->fetch_assoc();
        $contenido_actual = $publicacion['contenido'];
    } else {
        echo "Publicación no encontrada o no tienes permiso para editarla.";
        exit;
    }
} else {
    echo "ID de publicación no válido.";
    exit;
}

// Manejo del formulario de edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar'])) {
    $nuevoContenido = trim($_POST['contenido']);

    if (!empty($nuevoContenido) && strlen($nuevoContenido) <= 280) {
        $sqlActualizar = "UPDATE publicaciones SET contenido = ? WHERE idpublicacion = ? AND idusuario = ?";
        $stmt = $conexion->prepare($sqlActualizar);
        $stmt->bind_param("sii", $nuevoContenido, $idpublicacion, $idusuario);

        if ($stmt->execute()) {
            header("Location: perfil.php");
            exit;
        } else {
            echo "Error al actualizar la publicación: " . $stmt->error;
        }
    } else {
        echo "El contenido no puede estar vacío y debe tener un máximo de 280 caracteres.";
    }
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Publicación</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f3f3f3;
            text-align: center;
        }
        .container {
            width: 50%;
            margin: 50px auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
        }
        textarea {
            width: 100%;
            height: 150px;
            font-size: 16px;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-primary {
            background-color: #3498db;
            color: white;
        }
        .btn-danger {
            background-color: #e74c3c;
            color: white;
        }
        .char-count {
            text-align: right;
            font-size: 14px;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Editar Publicación</h1>
        <form method="POST">
            <textarea name="contenido" id="contenido" maxlength="280" required><?php echo htmlspecialchars($contenido_actual); ?></textarea>
            <div class="char-count" id="charCount">280 caracteres restantes</div>
            <button type="submit" name="editar" class="btn btn-primary">Guardar Cambios</button>
            <a href="perfil.php" class="btn btn-danger">Cancelar</a>
        </form>
    </div>

    <script>
        const textarea = document.getElementById("contenido");
        const charCount = document.getElementById("charCount");

        textarea.addEventListener("input", () => {
            const remaining = 280 - textarea.value.length;
            charCount.textContent = `${remaining} caracteres restantes`;

            charCount.style.color = remaining < 0 ? "red" : "#7f8c8d";
        });
    </script>
</body>
</html>

