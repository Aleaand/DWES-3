<?php
session_start();
require_once '../conexion.php';
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_estudiante = $_SESSION['usuario_id'];
    $id_profesor = $_POST['id_profesor'];
    $nombre_materia = $_POST['nombre_materia'];
    try {
        $conexionObjeto = new Conexion();
        $conexionBD = $conexionObjeto->ConexionBD();
        if ($conexionBD) {
            //Comprobar si ya esta escrito
            $sqlCheck = "SELECT id FROM asignaciones WHERE estudiante_id = :id_est AND profesor_id = :id_prof";
            $stCheck = $conexionBD->prepare($sqlCheck);
            $stCheck->execute([
                ':id_est' => $id_estudiante,
                ':id_prof' => $id_profesor
            ]);

            if ($stCheck->rowCount() > 0) {
                $_SESSION['mensaje_error'] = "Ya estás inscrito";
            } else {
                //Inscribirse 
                $sqlInsertar = "INSERT INTO asignaciones (estudiante_id, profesor_id) VALUES (:id_est, :id_prof)";
                $stInsertar = $conexionBD->prepare($sqlInsertar);
                $stInsertar->execute([
                    ':id_est' => $id_estudiante,
                    ':id_prof' => $id_profesor
                ]);
            }
            header("Location: panel_estudiante.php");
            exit();
        }

    } catch (PDOException $e) {
        $_SESSION['mensaje_error'] = "Error" . $e->getMessage();
        header("Location: panel_estudiante.php");
        exit();
    }
} else {
    header("Location: panel_profesor.php");
    exit();
}
?>