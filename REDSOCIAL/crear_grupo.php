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

// Obtener la lista de usuarios seguidos por el usuario logueado
$sql = "SELECT u.idusuario, u.nombre, u.apellido, IFNULL(u.imagen_perfil, 'imagenes/default-profile.png') AS imagen_perfil 
        FROM seguidores s 
        JOIN usuarios u ON s.idseguido = u.idusuario 
        WHERE s.idseguidor = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$resultado = $stmt->get_result();
$usuariosSeguidos = [];
while ($row = $resultado->fetch_assoc()) {
    $usuariosSeguidos[] = $row;
}
$stmt->close();
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Grupo</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            text-align: center;
            padding: 20px;
        }
        .usuarios-lista {
            list-style-type: none;
            padding: 0;
            max-width: 400px;
            margin: 0 auto;
        }
        .usuarios-lista li {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: background 0.3s;
        }
        .usuarios-lista li.seleccionado {
            background: #343a40;
            color: white;
        }
        .usuarios-lista img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }
        .btn-agregar {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 5px 10px;
            cursor: pointer;
            border-radius: 50%;
            font-size: 16px;
        }
        .btn-crear {
            display: none;
            margin-top: 20px;
            padding: 10px 20px;
            font-size: 16px;
            background-color: #007BFF;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-crear:hover {
            background-color: #0056b3;
        }
        /* Estilo para el botón de inicio */
        .btn-inicio {
            position: absolute;
            left: 20px;
            top: 20px;
            border: none;
            background: none;
            cursor: pointer;
        }
        .btn-inicio img {
            width: 30px;
            height: 30px;
        }
    </style>
</head>
<body>
    <!-- Botón de inicio -->
    <a href="inicio.php" class="btn-inicio">
        <img src="imagenes/casa.png" alt="Inicio">
    </a>

    <h2>Selecciona usuarios para el grupo</h2>
    <ul class="usuarios-lista" id="listaUsuarios">
        <?php foreach ($usuariosSeguidos as $usuario): ?>
            <li id="usuario-<?= $usuario['idusuario'] ?>">
                <img src="<?= htmlspecialchars($usuario['imagen_perfil']) ?>" alt="Foto de perfil">
                <span><?= htmlspecialchars($usuario['nombre'] . " " . $usuario['apellido']) ?></span>
                <button class="btn-agregar" onclick="agregarUsuario(<?= $usuario['idusuario'] ?>, this)">+</button>
            </li>
        <?php endforeach; ?>
    </ul>

    <button class="btn-crear" id="btnCrearGrupo" onclick="crearGrupo()">Crear Grupo</button>

    <script>
        let usuariosSeleccionados = [];

        function agregarUsuario(idUsuario, boton) {
            let elemento = document.getElementById("usuario-" + idUsuario);

            if (usuariosSeleccionados.includes(idUsuario)) {
                // Si ya está seleccionado, lo quitamos
                usuariosSeleccionados = usuariosSeleccionados.filter(id => id !== idUsuario);
                elemento.classList.remove("seleccionado");
                boton.innerText = "+";
            } else {
                // Si no está seleccionado, lo agregamos
                usuariosSeleccionados.push(idUsuario);
                elemento.classList.add("seleccionado");
                boton.innerText = "✓";
            }

            document.getElementById("btnCrearGrupo").style.display = usuariosSeleccionados.length > 0 ? "block" : "none";
        }

        function crearGrupo() {
            if (usuariosSeleccionados.length === 0) {
                alert("Selecciona al menos un usuario para crear un grupo.");
                return;
            }

            const form = document.createElement("form");
            form.method = "POST";
            form.action = "chat_grupo.php";
            
            usuariosSeleccionados.forEach(id => {
                let input = document.createElement("input");
                input.type = "hidden";
                input.name = "usuarios[]";
                input.value = id;
                form.appendChild(input);
            });
            
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>
