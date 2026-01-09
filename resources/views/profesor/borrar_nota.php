<?php
session_start();
require_once '../conexion.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'profesor') {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $idAsignacion = $_POST['id_asignacion'];
    $evaluacion = $_POST['evaluacion'];

    try {
        $conexionObjeto = new Conexion();
        $conexionBD = $conexionObjeto->ConexionBD();

        if ($conexionBD) {
            $consultaBorrar = "DELETE FROM notas WHERE asignacion_id = :idAsignacion AND evaluacion = :evaluacion";
            $stBorrar = $conexionBD->prepare($consultaBorrar);
            $stBorrar->execute([
                ':idAsignacion' => $idAsignacion,
                ':evaluacion' => $evaluacion
            ]);

            header("Location: panel_profesor.php");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['mensaje_error'] = "Error " . $e->getMessage();
        header("Location: panel_profesor.php");
        exit();
    }
} else {
    header("Location: panel_profesor.php");
    exit();
}
?>