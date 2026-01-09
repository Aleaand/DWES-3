<?php
session_start();
require_once '../conexion.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'estudiante') {
    header("Location: index.php");
    exit();
}

$id_estudiante = $_SESSION['usuario_id'];
$materias_agrupadas = [];
$oferta_materias = [];

try {
    $conexionObjeto = new Conexion();
    $conexionBD = $conexionObjeto->ConexionBD();

    if ($conexionBD) {
        $consultaNotas = "
            SELECT p.materia, p.nombre AS prof_nombre, p.apellidoa AS prof_apellido, 
                   n.evaluacion, n.nota
            FROM notas n
            JOIN asignaciones a ON n.asignacion_id = a.id
            JOIN profesores p ON a.profesor_id = p.id
            WHERE a.estudiante_id = :id_est
            ORDER BY p.materia ASC, n.evaluacion ASC
        ";
        $stNotas = $conexionBD->prepare($consultaNotas);
        $stNotas->execute([':id_est' => $id_estudiante]);
        $todasLasNotas = $stNotas->fetchAll(PDO::FETCH_ASSOC);

        foreach ($todasLasNotas as $fila) {
            $nombreMateria = $fila['materia'];
            if (!isset($materias_agrupadas[$nombreMateria])) {
                $materias_agrupadas[$nombreMateria] = [
                    'profesor' => $fila['prof_nombre'] . " " . $fila['prof_apellido'],
                    'notas' => [],
                    'suma' => 0
                ];
            }
            $materias_agrupadas[$nombreMateria]['notas'][] = $fila;
            $materias_agrupadas[$nombreMateria]['suma'] += $fila['nota'];
        }

        $consultaMaterias = "
            SELECT p.id, p.nombre, p.apellidoa, p.materia,
            (SELECT COUNT(*) FROM asignaciones a 
             WHERE a.profesor_id = p.id AND a.estudiante_id = :id_est) as ya_inscrito
            FROM profesores p
            ORDER BY p.materia ASC
        ";
        $stMat = $conexionBD->prepare($consultaMaterias);
        $stMat->execute([':id_est' => $id_estudiante]);
        $oferta_materias = $stMat->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Panel Estudiante</title>
    <link rel="stylesheet" href="../css/panel_estudiante.css">
</head>

<body>
    <div class="container">
        <header class="top-header">
            <h1 style="text-transform: uppercase;">Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?></h1>
            <a href="cerrar_sesion.php" class="btn-salir">Cerrar Sesión</a>
        </header>

        <?php
        if (isset($_SESSION['mensaje_exito'])) {
            echo "<div class='msg-ok'>" . $_SESSION['mensaje_exito'] . "</div>";
            unset($_SESSION['mensaje_exito']);
        }
        if (isset($_SESSION['mensaje_error'])) {
            echo "<div class='msg-error'>" . $_SESSION['mensaje_error'] . "</div>";
            unset($_SESSION['mensaje_error']);
        }
        ?>

        <div class="tabs-menu">
            <button class="tab-btn active" onclick="abrirTab(event, 'tab-notas')">Notas</button>
            <button class="tab-btn" onclick="abrirTab(event, 'tab-materias')">Materias</button>
            <button class="tab-btn" onclick="abrirTab(event, 'tab-descargas')">Descargas</button>
        </div>

        <div id="tab-notas" class="tab-content active-content">
            <h2>Calificaciones</h2>
            <?php if (count($materias_agrupadas) > 0): ?>
                <?php foreach ($materias_agrupadas as $nombreMateria => $datos): ?>
                    <?php 
                        $cantidad = count($datos['notas']);
                        $promedio = ($cantidad > 0) ? ($datos['suma'] / $cantidad) : 0;
                    ?>
                    <table>
                        <thead>
                            <tr>
                                <th colspan="2"style="text-transform: uppercase;">
                                    <?php echo htmlspecialchars($nombreMateria); ?> 
                                    (<?php echo htmlspecialchars($datos['profesor']); ?>)
                                </th>
                                <th>Promedio: <?php echo number_format($promedio, 2); ?></th>
                            </tr>
                            <tr>
                                <th>Evaluación</th>
                                <th>Nota</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($datos['notas'] as $notaIndividual): ?>
                                <tr>
                                    <td>Ev#: <?php echo $notaIndividual['evaluacion']; ?></td>
                                    <td><?php echo $notaIndividual['nota']; ?></td>
                                    <td><?php echo ($notaIndividual['nota'] >= 5) ? "Aprobado" : "Suspenso"; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No tienes notas registradas.</p>
            <?php endif; ?>
        </div>

        <div id="tab-materias" class="tab-content">
            <h2>Inscripción de Materias</h2>
            <table>
                <thead>
                    <tr>
                        <th>Materia</th>
                        <th>Profesor</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($oferta_materias as $materia): ?>
                        <tr>
                            <td style="text-transform: uppercase;"><strong><?php echo htmlspecialchars($materia['materia']); ?></strong></td>
                            <td style="text-transform: uppercase;"><?php echo htmlspecialchars($materia['nombre'] . " " . $materia['apellidoa']); ?></td>
                            <td>
                                <?php if ($materia['ya_inscrito'] > 0): ?>
                                    <span class="etiqueta-inscrito">Ya inscrito</span>
                                <?php else: ?>
                                    <form action="inscribir_materia.php" method="post">
                                        <input type="hidden" name="id_profesor" value="<?php echo $materia['id']; ?>">
                                        <input type="hidden" name="nombre_materia" value="<?php echo $materia['materia']; ?>">
                                        <input type="submit" value="Inscribirse">
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div id="tab-descargas" class="tab-content">
            <h2>Descargas</h2>
            <div style="text-align:center; padding: 40px;">
                <p>Descarga tu boletín de notas en formato JSON.</p>
                <br>
                <a href="descargar_notas.php" class="btn-descarga-grande">Descargar Notas (JSON)</a>
            </div>
        </div>

    </div>

    <script>
        function abrirTab(evt, tabName) {
            var i, tabcontent, tablinks;
            tabcontent = document.getElementsByClassName("tab-content");
            for (i = 0; i < tabcontent.length; i++) {
                tabcontent[i].style.display = "none";
            }
            tablinks = document.getElementsByClassName("tab-btn");
            for (i = 0; i < tablinks.length; i++) {
                tablinks[i].className = tablinks[i].className.replace(" active", "");
            }
            document.getElementById(tabName).style.display = "block";
            evt.currentTarget.className += " active";
        }
    </script>
</body>
</html>