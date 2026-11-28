<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['idusuario'])) {
    header("Location: iniciosesion.html");
    exit;
}

// Conexión a la base de datos
$servidor = "localhost";
$usuario = "root";
$contraseña_db = "";
$baseDeDatos = "redsocial";

$conexion = new mysqli($servidor, $usuario, $contraseña_db, $baseDeDatos);

// Verificar la conexión
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

$idusuario = $_SESSION['idusuario'];

// Manejar la publicación del contenido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['publicar'])) {
        // Validar que el campo está definido antes de acceder a él
        $contenido = isset($_POST['contenido']) ? trim($_POST['contenido']) : '';
        
        // Validar contenido
        if (!empty($contenido) && strlen($contenido) <= 280) {
            // Insertar la publicación en la base de datos
            $sql = "INSERT INTO publicaciones (idusuario, contenido, fecha_publicacion) VALUES (?, ?, NOW())";
            $stmt = $conexion->prepare($sql);

            if ($stmt === false) {
                die("Error al preparar la consulta: " . $conexion->error);
            }

            $stmt->bind_param("ss", $idusuario, $contenido);

            if ($stmt->execute()) {
                header("Location: perfil.php");
                exit;
            } else {
                echo "Error al realizar la publicación: " . $stmt->error;
            }

            $stmt->close();
        } else {
            echo "<script>alert('Por favor, ingresa un contenido válido de hasta 280 caracteres.');</script>";
        }
    } elseif (isset($_POST['descartar'])) {
        // Redirigir al perfil si se descarta
        header("Location: perfil.php");
        exit;
    }
}

// Cerrar la conexión a la base de datos
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publicar - Red Social</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f3f3f3;
        }
        .container {
            width: 100%;
            min-height: 100vh;
            background-color: white;
            padding: 20px;
            box-sizing: border-box;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header h1 {
            font-size: 32px;
            margin: 0;
        }
        .form-container {
            margin-top: 30px;
        }
        .form-container textarea {
            width: 100%;
            padding: 10px;
            height: 150px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }
        .form-container button {
            padding: 10px 20px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .form-container button:hover {
            background-color: #2980b9;
        }
        .form-container .descartar {
            background-color: #e74c3c;
        }
        .form-container .descartar:hover {
            background-color: #c0392b;
        }
        .character-count {
            text-align: right;
            font-size: 14px;
            margin-top: 5px;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Publicar un Pictexius</h1>
        </div>

        <div class="form-container">
            <form method="POST" action="">
                <textarea name="contenido" id="contenido" placeholder="Escribe lo que está pasando en tu vida" maxlength="280"></textarea>
                <div class="character-count" id="characterCount">280 caracteres restantes</div>
                
                <button type="submit" name="publicar">Publicar</button>
                <button type="submit" name="descartar" class="descartar">Descartar</button>
            </form>
        </div>
    </div>

    <script>
        const textarea = document.querySelector('textarea');
        const characterCount = document.getElementById('characterCount');

        textarea.addEventListener('input', () => {
            const remainingCharacters = 280 - textarea.value.length;
            characterCount.textContent = `${remainingCharacters} caracteres restantes`;

            characterCount.style.color = remainingCharacters < 0 ? 'red' : '#7f8c8d';
        });
    </script>
</body>
</html>
