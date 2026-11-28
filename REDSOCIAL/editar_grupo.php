<?php
// Iniciar sesión o verificar que el usuario es el administrador del grupo
session_start();
include("conexion.php");

$idgrupo = $_GET['idgrupo']; // Obtener el ID del grupo desde la URL

// Obtener los datos actuales del grupo desde la base de datos
$sql = "SELECT * FROM grupos WHERE idgrupo = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idgrupo);
$stmt->execute();
$result = $stmt->get_result();
$grupo = $result->fetch_assoc();

// Verificar si se obtuvieron los datos del grupo
if ($grupo) {
    // Si se envía el formulario para actualizar
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $nombre = $_POST['nombre'];
        $descripcion = $_POST['descripcion'];
        $foto_perfil = $grupo['foto_perfil']; // Mantener la foto existente, por si no se sube una nueva

        // Si se sube una nueva foto de perfil
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] == 0) {
            $target_dir = "uploads/"; // Directorio de subida
            $target_file = $target_dir . basename($_FILES["foto_perfil"]["name"]);
            
            // Mover el archivo subido al servidor
            if (move_uploaded_file($_FILES["foto_perfil"]["tmp_name"], $target_file)) {
                $foto_perfil = $target_file; // Guardar la ruta de la nueva foto
            } else {
                echo "Error al subir la imagen.";
            }
        }

        // Actualizar los datos del grupo en la base de datos
        $sql_update = "UPDATE grupos SET nombre = ?, descripcion = ?, foto_perfil = ? WHERE idgrupo = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sssi", $nombre, $descripcion, $foto_perfil, $idgrupo);

        if ($stmt_update->execute()) {
            // Redirigir al chat del grupo después de guardar los cambios
            header("Location: chat_grupo.php?idgrupo=" . $idgrupo);
            exit();
        } else {
            echo "Error al actualizar el grupo: " . $stmt_update->error;
        }

        $stmt_update->close();
    }
} else {
    echo "No se encontró el grupo.";
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Grupo</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 80%;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        h1 {
            text-align: center;
            color: #5e5e5e;
        }
        label {
            font-size: 16px;
            font-weight: bold;
            display: block;
            margin-bottom: 8px;
        }
        input[type="text"], textarea, input[type="file"] {
            width: 100%;
            padding: 12px;
            margin: 8px 0 20px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea {
            height: 150px;
            resize: vertical;
        }
        button {
            background-color: #4CAF50;
            color: white;
            font-size: 16px;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: #45a049;
        }
        .error-message {
            color: red;
            font-size: 14px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Editar Grupo</h1>
        
        <!-- Formulario para editar el grupo -->
        <form method="POST" action="editar_grupo.php?idgrupo=<?php echo $_GET['idgrupo']; ?>" enctype="multipart/form-data">
            <label for="nombre">Nombre del grupo:</label>
            <input type="text" name="nombre" id="nombre" value="<?php echo htmlspecialchars($grupo['nombre']); ?>" required>

            <label for="descripcion">Descripción:</label>
            <textarea name="descripcion" id="descripcion" required><?php echo htmlspecialchars($grupo['descripcion']); ?></textarea>

            <label for="foto_perfil">Foto de perfil:</label>
            <input type="file" name="foto_perfil" id="foto_perfil">
            <?php if ($grupo['foto_perfil']) { ?>
                <p>Foto actual: <img src="<?php echo $grupo['foto_perfil']; ?>" alt="Foto de perfil" width="100" height="100"></p>
            <?php } ?>

            <button type="submit">Guardar cambios</button>
        </form>
    </div>
</body>
</html>
