<?php
session_start();
if (!isset($_SESSION['idusuario'])) {
    header("Location: iniciosesion.html");
    exit;
}

$servidor = "localhost";
$usuario = "root";
$contraseña_db = "";
$baseDeDatos = "redsocial";

// Crear la conexión a la base de datos
$conexion = new mysqli($servidor, $usuario, $contraseña_db, $baseDeDatos);

// Verificar si la conexión es exitosa
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

$idusuario = $_SESSION['idusuario'];

// Búsqueda de usuarios
$busqueda = "";
$resultados = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $busqueda = trim($_POST['busqueda']);
    
    if (!empty($busqueda)) {
        $sqlBusqueda = "SELECT idusuario, nombre, apellido, nombre_usuario, IFNULL(imagen_perfil, 'imagenes/default-profile.png') AS imagen_perfil 
                        FROM usuarios WHERE nombre LIKE ? OR apellido LIKE ? OR nombre_usuario LIKE ?";
        $stmt = $conexion->prepare($sqlBusqueda);
        if ($stmt === false) {
            die('Error en la preparación de la consulta: ' . $conexion->error);
        }
        $param = "%$busqueda%";
        $stmt->bind_param("sss", $param, $param, $param);
        $stmt->execute();
        $resultadoBusqueda = $stmt->get_result();
        
        while ($row = $resultadoBusqueda->fetch_assoc()) {
            $resultados[] = $row;
        }

        $stmt->close();
    }
}

// Obtener el historial de chats (usuarios y grupos)
$sqlHistorial = "
    SELECT DISTINCT u.idusuario, u.nombre, u.apellido, u.nombre_usuario, 
           IFNULL(u.imagen_perfil, 'imagenes/default-profile.png') AS imagen_perfil, 
           'usuario' AS tipo, NULL AS nombre_grupo, NULL AS idgrupo
    FROM usuarios u
    JOIN mensajes m ON (u.idusuario = m.idremitente OR u.idusuario = m.iddestinatario)
    WHERE (m.idremitente = ? OR m.iddestinatario = ?) AND u.idusuario != ?
    
    UNION
    
    SELECT DISTINCT g.idgrupo, g.nombre, NULL AS apellido, NULL AS nombre_usuario, 
           IFNULL(g.foto_perfil, 'imagenes/grupo.png') AS imagen_perfil, 
           'grupo' AS tipo, g.nombre AS nombre_grupo, g.idgrupo
    FROM grupos g
    JOIN miembros_grupo mg ON g.idgrupo = mg.idgrupo
    WHERE mg.idusuario = ? 
    ORDER BY nombre_grupo";

$stmt = $conexion->prepare($sqlHistorial);
if ($stmt === false) {
    die('Error en la preparación de la consulta: ' . $conexion->error);
}
$stmt->bind_param("iiii", $idusuario, $idusuario, $idusuario, $idusuario);
$stmt->execute();
$resultadoHistorial = $stmt->get_result();

$historialChats = [];
while ($row = $resultadoHistorial->fetch_assoc()) {
    $historialChats[] = $row;
}
$stmt->close();

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensajes - Red Social</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            height: 100vh;
            margin: 0;
            padding-top: 20px;
        }

        .header {
            background-color: #2c3e50;
            color: white;
            padding: 15px;
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .nav {
            display: flex;
            justify-content: center;
            gap: 50px;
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

        h2 {
            color: #333;
        }

        .search-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        input[type="text"] {
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 300px;
        }

        .btn-buscar {
            padding: 10px 20px;
            font-size: 16px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-buscar:hover {
            background-color: #45a049;
        }

        .btn-crear-grupo {
            padding: 10px 20px;
            font-size: 16px;
            background-color: #007BFF;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .btn-crear-grupo:hover {
            background-color: #0056b3;
        }

        ul {
            list-style-type: none;
            padding: 0;
            margin: 20px 0;
        }

        li {
            display: flex;
            align-items: center;
            margin: 10px 0;
        }

        img {
            margin-right: 10px;
            border-radius: 50%
        }

        a {
            color: #4CAF50;
            text-decoration: none;
            margin-left: 10px;
        }

        a:hover {
            text-decoration: underline;
        }

        .results, .historial {
            width: 80%;
            max-width: 600px;
            text-align: left;
            margin-top: 20px;
        }

        .no-results {
            color: red;
        }

        .historial h3 {
            margin-top: 40px;
        }

        .img-sobre {
            border-radius: 0;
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
                <img src="imagenes/sobre.png" alt="Mensajes" class="img-sobre">
            </a>
        </div>
    </div>

    <h2>Buscar usuarios para chatear:</h2>
    <div class="search-container">
        <form method="POST" style="display: flex; gap: 10px;">
            <input type="text" name="busqueda" placeholder="Buscar por nombre, apellido o usuario..." value="<?= htmlspecialchars($busqueda) ?>">
            <button type="submit" class="btn-buscar">Buscar</button>
        </form>
        <form action="crear_grupo.php" method="post">
            <button type="submit" class="btn-crear-grupo">Crear Grupo</button>
        </form>
    </div>

    <div class="results">
        <?php if (!empty($resultados)): ?>
            <h3>Resultados de la búsqueda:</h3>
            <ul>
                <?php foreach ($resultados as $usuario): ?>
                    <li>
                        <img src="<?= htmlspecialchars($usuario['imagen_perfil']) ?>" alt="Foto de perfil" width="40" height="40">
                        <?= htmlspecialchars($usuario['nombre'] . " " . $usuario['apellido']); ?>
                        <a href="chat.php?idusuario=<?= $usuario['idusuario']; ?>">Enviar mensaje</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <p class="no-results">No se encontraron usuarios.</p>
        <?php endif; ?>
    </div>

    <div class="historial">
        <h3>Historial de chats:</h3>
        <ul>
            <?php foreach ($historialChats as $chat): ?>
                <?php if ($chat['tipo'] == 'usuario'): ?>
                    <li>
                        <img src="<?= htmlspecialchars($chat['imagen_perfil']) ?>" alt="Foto de perfil" width="40" height="40">
                        <?= htmlspecialchars($chat['nombre'] . " " . $chat['apellido']); ?>
                        <a href="chat.php?idusuario=<?= $chat['idusuario']; ?>">Abrir chat</a>
                    </li>
                <?php elseif ($chat['tipo'] == 'grupo' && isset($chat['idgrupo'])): ?>
                    <li>
                        <img src="<?= htmlspecialchars($chat['imagen_perfil']) ?>" alt="Foto de grupo" width="40" height="40">
                        <?= htmlspecialchars($chat['nombre_grupo']); ?>
                        <a href="chat_grupo.php?idgrupo=<?= htmlspecialchars($chat['idgrupo']); ?>">Abrir grupo</a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </div>

</body>
</html>
