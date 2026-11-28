<?php
session_start(); // Iniciar la sesión
include 'conexion.php';  // Conexión a la base de datos

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$conn->ping()) {
        die("<p class='error'>Error al conectar a la base de datos. Intenta más tarde.</p>");
    }

    $required_fields = ['nombre', 'apellido', 'nombre_usuario', 'email', 'contraseña', 'genero', 'fecha_nacimiento'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            die("<p class='error'>Por favor, completa todos los campos obligatorios.</p>");
        }
    }

    $nombre = $conn->real_escape_string(trim($_POST['nombre']));
    $apellido = $conn->real_escape_string(trim($_POST['apellido']));
    $nombre_usuario = $conn->real_escape_string(trim($_POST['nombre_usuario']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $contraseña = password_hash($_POST['contraseña'], PASSWORD_DEFAULT);
    $genero = $conn->real_escape_string($_POST['genero']);
    $fecha_nacimiento = $conn->real_escape_string($_POST['fecha_nacimiento']);

    $check_query = "SELECT idusuario FROM usuarios WHERE nombre_usuario = ? OR email = ?";
    $stmt = $conn->prepare($check_query);
    if (!$stmt) {
        die("<p class='error'>Error al preparar la consulta: " . htmlspecialchars($conn->error) . "</p>");
    }

    $stmt->bind_param('ss', $nombre_usuario, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<p class='error'>El nombre de usuario o el correo electrónico ya están en uso.</p>";
    } else {
        $insert_query = "INSERT INTO usuarios (nombre, apellido, nombre_usuario, email, contraseña, genero, fecha_nacimiento)
                         VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_query);

        if (!$stmt) {
            die("<p class='error'>Error al preparar la consulta: " . htmlspecialchars($conn->error) . "</p>");
        }

        $stmt->bind_param('sssssss', $nombre, $apellido, $nombre_usuario, $email, $contraseña, $genero, $fecha_nacimiento);

        if ($stmt->execute()) {
            // Obtener el ID del usuario recién registrado
            $idusuario = $stmt->insert_id;
            $_SESSION['idusuario'] = $idusuario; // Guardar en la sesión

            // Redirigir al perfil del usuario
            header("Location: perfil.php");
            exit;
        } else {
            echo "<p class='error'>Error al registrar usuario: " . htmlspecialchars($stmt->error) . "</p>";
        }
    }
}
?>
