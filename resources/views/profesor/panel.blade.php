<?php
session_start();
require_once '../conexion.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'profesor') {
    header("Location: index.php");
    exit();
}

function obtenerHistorialYPromedio($conexion, $idAsignacion)
{
    $consultaNotas = "SELECT evaluacion, nota FROM notas WHERE asignacion_id = :idAsignacion ORDER BY evaluacion ASC";
    $stNotas = $conexion->prepare($consultaNotas);
    $stNotas->execute([':idAsignacion' => $idAsignacion]);
    $misNotas = $stNotas->fetchAll(PDO::FETCH_ASSOC);

    $sumaNotas = 0;
    $cantidadNotas = count($misNotas);

    if ($cantidadNotas > 0) {
        foreach ($misNotas as $unaNota) {
            $sumaNotas += $unaNota['nota'];
            echo "<span>";
            echo "Ev#" . $unaNota['evaluacion'] . ": <strong>" . $unaNota['nota'] . "</strong>";
            echo "</span> ";
        }

        $promedioFinal = $sumaNotas / $cantidadNotas;
        echo "<br><br>";
        echo "<strong>Promedio: " . number_format($promedioFinal, 2) . "</strong>";
    } else {
        echo "<em>Sin notas</em>";
    }
}

$idProfesor = $_SESSION['usuario_id'];
$listaEstudiantes = [];
$busqueda = "";

if (isset($_POST['busqueda'])) {
    $busqueda = $_POST['busqueda'];
}

try {
    $conexionObjeto = new Conexion();
    $conexionBD = $conexionObjeto->ConexionBD();

    if ($conexionBD) {
        $sqlBase = "
            SELECT e.nombre, e.apellidoa, e.apellidob, a.id AS id_asignacion
            FROM estudiantes e
            JOIN asignaciones a ON e.id = a.estudiante_id
            WHERE a.profesor_id = :idProfesor
        ";

        if ($busqueda != "") {
            $sqlBase .= " AND (e.nombre ILIKE :busqueda OR e.apellidoa ILIKE :busqueda)";
        }

        $sqlBase .= " ORDER BY e.apellidoa ASC";

        $stEstudiantes = $conexionBD->prepare($sqlBase);

        $params = [':idProfesor' => $idProfesor];

        if ($busqueda != "") {
            $params[':busqueda'] = "%$busqueda%";
        }

        $stEstudiantes->execute($params);
        $listaEstudiantes = $stEstudiantes->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    echo "Error" . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Profesor</title>
    <link rel="stylesheet" href="../css/panel_profesor.css">
</head>

<body>
    <h1>Bienvenido profesor <?php echo htmlspecialchars($_SESSION['nombre']); ?></h1>

    <div class="mensajes">
        <?php
if (isset($_SESSION['mensaje_exito'])) {
    echo "<p><strong>" . $_SESSION['mensaje_exito'] . "</strong></p>";
    unset($_SESSION['mensaje_exito']);
}
if (isset($_SESSION['mensaje_error'])) {
    echo "<p><strong>" . $_SESSION['mensaje_error'] . "</strong></p>";
    unset($_SESSION['mensaje_error']);
}
        ?>
    </div>

    <form action="panel_profesor.php" method="post">
        <label>Buscar alumno:</label>
        <input type="text" name="busqueda" value="<?php echo htmlspecialchars($busqueda); ?>"
            placeholder="Nombre o apellido...">

        <div>
            <input type="submit" value="Buscar">
            <a href="panel_profesor.php" style="flex:1; text-decoration:none;">
                <button type="button" style="width:100%;">Limpiar</button>
            </a>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>Alumno</th>
                <th>Notas</th>
                <th>Agregar Nota</th>
                <th>Borrar Nota</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($listaEstudiantes as $estudiante): ?>
            <tr>
                <td style="text-transform: uppercase;">
                    <?php    echo htmlspecialchars($estudiante['nombre'] . " " . $estudiante['apellidoa'] . " " . $estudiante['apellidob']); ?>
                </td>

                <td>
                    <?php
    if ($conexionBD) {
        obtenerHistorialYPromedio($conexionBD, $estudiante['id_asignacion']);
    }
                        ?>
                </td>

                <td>
                    <form action="guardar_nota.php" method="post">
                        <input type="hidden" name="id_asignacion"
                            value="<?php    echo $estudiante['id_asignacion']; ?>">

                        <label>Ev#:</label>
                        <input type="number" name="evaluacion" min="1" max="10" required>

                        <label>Nota:</label>
                        <input type="number" name="nota" min="0" max="10" step="0.01" required>

                        <input type="submit" value="Guardar">
                    </form>
                </td>

                <td>
                    <form action="borrar_nota.php" method="post"
                        onsubmit="return confirm('¿Estás seguro de borrar esta nota?');">
                        <input type="hidden" name="id_asignacion"
                            value="<?php    echo $estudiante['id_asignacion']; ?>">

                        <label>Ev#:</label>
                        <input type="number" name="evaluacion" min="1" max="10" required>

                        <input type="submit" value="Borrar">
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <a href="cerrar_sesion.php">Cerrar Sesión</a>
</body>

</html>