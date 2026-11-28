<?php
session_start();
if (!isset($_SESSION['idusuario'])) {
    header("Location: iniciosesion.html");
    exit;
}

include 'conexion.php'; // Conexión a la base de datos

$busqueda = "";
$resultados = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $busqueda = trim($_POST['busqueda']);
    
    if (!empty($busqueda)) {
        $sql = "SELECT idusuario, nombre, apellido, nombre_usuario, IFNULL(imagen_perfil, 'imagenes/default-profile.png') AS imagen_perfil FROM usuarios 
                WHERE nombre LIKE ? OR apellido LIKE ? OR nombre_usuario LIKE ?";
        $stmt = $conn->prepare($sql);
        $param = "%$busqueda%";
        $stmt->bind_param("sss", $param, $param, $param);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $resultados[] = $row;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar Usuarios</title>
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
            background-color: #2c3e50;
            color: white;
            padding: 15px;
            display: flex;
            justify-content: center;
        }
        .nav {
            display: flex;
            justify-content: center; /* Centra los botones */
            gap: 50px; /* Espaciado uniforme */
        }
        .nav a {
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        .nav img {
            width: 40px;
            height: 40px;
        }
        .search-box {
            text-align: center;
            margin-top: 20px;
        }
        input[type="text"] {
            padding: 10px;
            width: 800px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        button {
            padding: 10px 15px;
            border: none;
            background-color: #3498db;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }
        .results {
            margin-top: 20px;
            text-align: left;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: left; /* Centra los resultados */
        }
        .user {
            background-color: white;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            /* Se eliminó el borde */
            width: 700px;
            display: flex;
            align-items: center; /* Alinea imagen y texto */
            gap: 10px;
        }
        .user img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        .user .info {
            display: flex;
            flex-direction: column;
        }
        .user a {
            text-decoration: none;
            color: black;
            font-weight: bold;
            font-size: 20px; /* Aumenté el tamaño de la fuente */
        }

        .user p {
            margin: 0;
            color: gray;
            font-size: 16px; /* Aumenté el tamaño de la fuente */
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
            <img src="imagenes/lapiz.png" alt="Editar perfil">
        </a>
        <a href="perfil.php">
            <img src="imagenes/usuario.png" alt="Perfil">
        </a>
        <a href="notificaciones.php">
            <img src="imagenes/campana.png" alt="Notificaciones">
        </a>
        <a href="enviar_mensaje.php">
            <img src="imagenes/sobre.png" alt="Mensajes">
        </a>
    </div>
</div>

<div class="container">
    <h2 style="text-align: center;">Buscar Usuarios</h2>
    <form method="POST" class="search-box">
        <input type="text" name="busqueda" placeholder="Buscar por nombre, apellido o usuario..." value="<?= htmlspecialchars($busqueda) ?>">
        <button type="submit">Buscar</button>
    </form>

    <div class="results">
        <?php if (!empty($resultados)): ?>
            <h3>Resultados:</h3>
            <?php foreach ($resultados as $usuario): ?>
                <div class="user">
                    <!-- Foto de perfil desde la base de datos -->
                    <img src="<?= htmlspecialchars($usuario['imagen_perfil']) ?>" alt="Foto de perfil">
                    <div class="info">
                        <a href="perfil_usuario.php?id=<?= $usuario['idusuario'] ?>">
                            <?= htmlspecialchars($usuario['nombre'] . " " . $usuario['apellido']) ?>
                        </a>
                        <p>@<?= htmlspecialchars($usuario['nombre_usuario']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <p>No se encontraron usuarios.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
