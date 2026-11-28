<?php
session_start();
if (!isset($_SESSION['idusuario'])) {
    header("Location: iniciosesion.html");
    exit;
}

include 'conexion.php';

$idusuario = $_SESSION['idusuario'];

// Obtener la imagen actual del usuario
$sql = "SELECT IFNULL(imagen_perfil, 'imagenes/default-profile.png') AS imagen_perfil FROM usuarios WHERE idusuario = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();
$stmt->close();

$mensaje = "";

// Manejar la subida de imagen
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_FILES["nueva_imagen"]) && $_FILES["nueva_imagen"]["error"] == 0) {
        $directorioDestino = "imagenes_perfil/";
        $archivoDestino = $directorioDestino . basename($_FILES["nueva_imagen"]["name"]);
        $tipoArchivo = strtolower(pathinfo($archivoDestino, PATHINFO_EXTENSION));

        // Validar tipo de archivo
        if (!in_array($tipoArchivo, ["jpg", "jpeg", "png", "gif"])) {
            $mensaje = "⚠️ Solo se permiten archivos JPG, JPEG, PNG o GIF.";
        } else {
            // Mover archivo a la carpeta de imágenes de perfil
            if (move_uploaded_file($_FILES["nueva_imagen"]["tmp_name"], $archivoDestino)) {
                // Actualizar la imagen en la base de datos
                $sqlUpdate = "UPDATE usuarios SET imagen_perfil = ? WHERE idusuario = ?";
                $stmt = $conn->prepare($sqlUpdate);
                $stmt->bind_param("si", $archivoDestino, $idusuario);
                if ($stmt->execute()) {
                    header("Location: perfil.php");
                    exit;
                } else {
                    $mensaje = "❌ Error al actualizar la imagen.";
                }
                $stmt->close();
            } else {
                $mensaje = "❌ Error al subir la imagen.";
            }
        }
    } else {
        $mensaje = "⚠️ No se ha seleccionado ninguna imagen.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Foto de Perfil</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            background-color: #f3f3f3;
            margin: 0;
            padding: 0;
        }
        .container {
            margin-top: 50px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            width: 50%;
            margin: auto;
            box-shadow: 0px 0px 10px 0px #00000033;
        }
        img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin-bottom: 20px;
        }
        input[type="file"] {
            margin-bottom: 10px;
        }
        button {
            background-color: #3498db;
            color: white;
            padding: 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background-color: #2980b9;
        }
        .mensaje {
            margin-top: 10px;
            color: red;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Cambiar Foto de Perfil</h2>
    <img src="<?php echo htmlspecialchars($usuario['imagen_perfil']); ?>" alt="Foto de perfil actual">
    
    <form action="editar_foto.php" method="POST" enctype="multipart/form-data">
        <input type="file" name="nueva_imagen" accept="image/*" required>
        <br>
        <button type="submit">Actualizar Foto</button>
    </form>

    <p class="mensaje"><?php echo $mensaje; ?></p>

    <br>
    <a href="perfil.php"><button>Cancelar</button></a>
</div>

</body>
</html>
