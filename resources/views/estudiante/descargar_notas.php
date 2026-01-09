<?php
session_start();
require_once '../conexion.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'estudiante') {
    header("Location: index.php");
    exit();
}

$idEstudiante = $_SESSION['usuario_id'];
$nombreEstudiante = $_SESSION['nombre'];

try {
    $conexionObjeto = new Conexion();
    $conexionBD = $conexionObjeto->ConexionBD();

    if ($conexionBD) {
        $consulta = "
            SELECT p.materia, 
                   CONCAT(p.nombre, ' ', p.apellidoa) AS profesor,
                   p.correo AS correoprofesor, 
                   n.evaluacion, 
                   n.nota, 
                   n.fecha
            FROM notas n
            JOIN asignaciones a ON n.asignacion_id = a.id
            JOIN profesores p ON a.profesor_id = p.id
            WHERE a.estudiante_id = :idEst
            ORDER BY p.materia ASC, n.evaluacion ASC
        ";

        $st = $conexionBD->prepare($consulta);
        $st->execute([':idEst' => $idEstudiante]);
        $resultadosPlanos = $st->fetchAll(PDO::FETCH_ASSOC);

        $materiasAgrupadas = [];

        foreach ($resultadosPlanos as $fila) {
            $nombreMateria = $fila['materia'];
            if (!isset($materiasAgrupadas[$nombreMateria])) {
                $materiasAgrupadas[$nombreMateria] = [
                    'materia' => $nombreMateria,
                    'profesor' => $fila['profesor'],
                    'correoProfesor' => $fila['correoprofesor'],
                    'calificaciones' => []
                ];
            }
            $materiasAgrupadas[$nombreMateria]['calificaciones'][] = [
                'evaluacion' => $fila['evaluacion'],
                'nota' => $fila['nota'],
                'fecha' => $fila['fecha']
            ];
        }
        $listaFinalMaterias = array_values($materiasAgrupadas);
        $documento = [
            'estudiante' => $nombreEstudiante,
            'fechaDescarga' => date('Y-m-d H:i:s'),
            'totalMaterias' => count($listaFinalMaterias),
            'boletin' => $listaFinalMaterias
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="boletinNotas' . $nombreEstudiante . '.json"');
        echo json_encode($documento, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit();
    }

} catch (PDOException $e) {
    echo "Error al generar el archivo: " . $e->getMessage();
}
?>