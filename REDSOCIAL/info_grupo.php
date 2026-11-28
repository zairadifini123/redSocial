<?php
session_start(); // Asegúrate de iniciar la sesión para acceder al ID del usuario logueado
include 'conexion.php'; // Conexión a la base de datos

// Verificar si se ha pasado el idgrupo en la URL
if (isset($_GET['idgrupo'])) {
    $idgrupoSeleccionado = intval($_GET['idgrupo']); // Convertimos el valor a un entero para evitar inyecciones SQL
} else {
    // Si no se ha pasado el idgrupo, redirigir a la página de inicio
    header('Location: grupos.php');
    exit;
}

// Consulta para obtener la información del grupo seleccionado
$query = "
    SELECT 
        g.idgrupo, g.nombre AS nombre_grupo, g.descripcion, g.fecha_creacion, g.privado, g.foto_perfil,
        COUNT(mg.idusuario) AS cantidad_miembros
    FROM grupos g
    LEFT JOIN miembros_grupo mg ON g.idgrupo = mg.idgrupo
    WHERE g.idgrupo = ?
    GROUP BY g.idgrupo
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $idgrupoSeleccionado);
$stmt->execute();
$result = $stmt->get_result();

$grupo = null;

if ($result->num_rows > 0) {
    $grupo = $result->fetch_assoc();
}

// Obtener los miembros del grupo seleccionado
$queryMiembros = "
    SELECT mg.idgrupo, u.idusuario, u.nombre, u.apellido, u.nombre_usuario, u.imagen_perfil 
    FROM miembros_grupo mg
    JOIN usuarios u ON mg.idusuario = u.idusuario
    WHERE mg.idgrupo = ?
";

$stmtMiembros = $conn->prepare($queryMiembros);
$stmtMiembros->bind_param("i", $idgrupoSeleccionado);
$stmtMiembros->execute();
$resultMiembros = $stmtMiembros->get_result();

$miembros = [];

if ($resultMiembros->num_rows > 0) {
    while ($row = $resultMiembros->fetch_assoc()) {
        $miembros[] = $row;
    }
}

$stmt->close();
$stmtMiembros->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles del Grupo</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        h1 {
            margin: 20px;
            color: #333;
        }
        .container {
            width: 90%;
            max-width: 600px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .grupo {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 100%;
            position: relative; /* Agregado para posicionar el botón de la flecha */
        }
        .grupo img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            margin-bottom: 10px;
        }
        .btn-inicio {
            position: absolute;
            top: 10px;
            left: 10px; /* Coloca el botón a la izquierda */
            width: 30px;
            height: 30px;
        }
        .btn-inicio img {
            width: 100%;
            height: 100%;
        }
        .grupo h2 {
            margin: 5px 0;
            color: #007bff;
            font-size: 22px;
        }
        .grupo p {
            margin: 5px 0;
            color: #555;
        }
        .cantidad-miembros {
            font-weight: bold;
            color: #333;
            font-size: 18px;
        }
        .descripcion {
            color: #666;
            font-style: italic;
            margin-bottom: 15px;
        }
        .miembros {
            margin-top: 10px;
            text-align: left;
        }
        .miembro {
            display: flex;
            align-items: center;
            background: #f9f9f9;
            padding: 10px;
            border-radius: 6px;
            margin: 5px 0;
        }
        .miembro img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }
        .miembro a {
            color: #007bff;
            text-decoration: none;
        }
        .miembro a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($grupo): ?>
            <div class="grupo">
                <?php if ($grupo['foto_perfil']): ?>
                    <img src="<?php echo htmlspecialchars($grupo['foto_perfil']); ?>" alt="Foto del grupo">
                <?php endif; ?>
                <a href="enviar_mensaje.php" class="btn-inicio">
                    <img src="imagenes/flecha.png" alt="Inicio">
                </a>
                <h2><?php echo htmlspecialchars($grupo['nombre_grupo']); ?></h2>
                <p class="cantidad-miembros"><?php echo $grupo['cantidad_miembros']; ?> miembros</p>
                <p class="descripcion"><?php echo htmlspecialchars($grupo['descripcion']); ?></p>

                <h3>Miembros:</h3>
                <div class="miembros">
                    <?php if (!empty($miembros)): ?>
                        <?php foreach ($miembros as $miembro): ?>
                            <div class="miembro">
                                <?php if ($miembro['imagen_perfil']): ?>
                                    <a href="perfil_usuario.php?id=<?php echo $miembro['idusuario']; ?>">
                                        <img src="<?php echo htmlspecialchars($miembro['imagen_perfil']); ?>" alt="Foto de perfil">
                                    </a>
                                <?php endif; ?>
                                <a href="perfil_usuario.php?id=<?php echo $miembro['idusuario']; ?>">
                                    <span><?php echo htmlspecialchars($miembro['nombre'] . ' ' . $miembro['apellido']); ?> (<?php echo htmlspecialchars($miembro['nombre_usuario']); ?>)</span>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No hay miembros en este grupo.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <p>Grupo no encontrado.</p>
        <?php endif; ?>
    </div>
</body>
</html>
