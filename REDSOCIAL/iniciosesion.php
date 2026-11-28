<?php
session_start();

$servidor = "localhost";
$usuario = "root";
$contraseña_db = "";  
$baseDeDatos = "redsocial";

// Crear la conexión
$conexion = new mysqli($servidor, $usuario, $contraseña_db, $baseDeDatos);

// Verificación de la conexión a la base de datos
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

// Verificar si se ha enviado el formulario de inicio de sesión
if (isset($_POST['iniciarsesion'])) {
    // Obtener y sanitizar los datos del formulario
    $email = htmlspecialchars($_POST['email']);
    $contraseña = $_POST['password'];

    // Consultar la base de datos para verificar el usuario
    $sql = "SELECT idusuario, nombre, contraseña FROM usuarios WHERE email = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();

        // Verificar si la contraseña es correcta
        if (password_verify($contraseña, $usuario['contraseña'])) {
            // Iniciar sesión
            $_SESSION['idusuario'] = $usuario['idusuario'];
            $_SESSION['nombre'] = $usuario['nombre'];

            // Redirigir al perfil
            header("Location: perfil.php");
            exit;
        }
    }

    // Si falla la autenticación, redirigir de nuevo al formulario de inicio de sesión
    header("Location: iniciosesion.html");
    exit;
}

$conexion->close();
?>
