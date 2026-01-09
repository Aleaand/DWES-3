<?php
session_start();
require_once '../conexion.php'; 
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $idAsignacion = $_POST['id_asignacion'];
    $evaluacion = $_POST['evaluacion'];
    $nota = $_POST['nota'];

    try {
        $conexionObjeto = new Conexion();
        $conexionBD = $conexionObjeto->ConexionBD();

        if ($conexionBD) {
            $consultaVerificar = "SELECT id FROM notas WHERE asignacion_id = :idAsignacion AND evaluacion = :evaluacion";
            $stVerificar = $conexionBD->prepare($consultaVerificar);
            $stVerificar->execute([
                ':idAsignacion' => $idAsignacion,
                ':evaluacion' => $evaluacion
            ]);

            if ($stVerificar->rowCount() > 0) {
                $_SESSION['mensaje_error'] = "Error: La evaluación $evaluacion ya existe para este alumno.";
            } else {
                $consultaInsertar = "INSERT INTO notas (asignacion_id, evaluacion, nota) VALUES (:idAsignacion, :evaluacion, :nota)";
                $stInsertar = $conexionBD->prepare($consultaInsertar);
                $stInsertar->execute([
                    ':idAsignacion' => $idAsignacion,
                    ':evaluacion' => $evaluacion,
                    ':nota' => $nota
                ]);
                
                $_SESSION['mensaje_exito'] = "Nota guardada correctamente.";
            }
            header("Location: panel_profesor.php");
            exit();
        }

    } catch (PDOException $e) {
        $_SESSION['mensaje_error'] = "Error: " . $e->getMessage();
        header("Location: panel_profesor.php");
        exit();
    }
} else {
    header("Location: panel_profesor.php");
    exit();
}
?>