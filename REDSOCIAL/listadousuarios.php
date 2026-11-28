<?php
// Incluir el archivo de conexión
include 'conexion.php';

// Consulta SQL ajustada a las columnas existentes
$sql = "SELECT idusuario, nombre, apellido, email, nombre_usuario, contraseña FROM usuarios";
$result = $conn->query($sql);

// Mostrar resultados
if ($result->num_rows > 0) {
    // Estilos CSS para la tabla y la página
    echo "
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            text-align: center;
            margin: 0;
            padding: 0;
        }

        h1 {
            color: #333;
            margin: 20px 0;
        }

        table {
            width: 80%;
            margin: 20px auto;
            border-collapse: collapse;
            background: white;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
        }

        th, td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background-color: #007BFF;
            color: white;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tr:hover {
            background-color: #e1e1e1;
        }
    </style>";

    // Iniciar la tabla
    echo "<table>";
    echo "<tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Apellido</th>
            <th>Email</th>
            <th>Nombre de usuario</th>
            <th>Contraseña</th>
          </tr>";

    // Recorrer los datos
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row["idusuario"]) . "</td>";
        echo "<td>" . htmlspecialchars($row["nombre"]) . "</td>";
        echo "<td>" . htmlspecialchars($row["apellido"]) . "</td>";
        echo "<td>" . htmlspecialchars($row["email"]) . "</td>";
        echo "<td>" . htmlspecialchars($row["nombre_usuario"]) . "</td>";
        echo "<td>" . htmlspecialchars($row["contraseña"]) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No se encontraron registros.</p>";
}

// Cerrar conexión
$conn->close();
?>

