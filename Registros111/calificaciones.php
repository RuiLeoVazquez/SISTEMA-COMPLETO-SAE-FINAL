<?php
require 'funciones.php';
pedir_personal();

$mensaje = '';
$clase = 'success';

$admin = es_admin() ? 1 : 0;
$profesor = $_SESSION['idprof'];

// Guardar: llega notas[id_asignacion][unidad1..unidad4]
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['notas']) && is_array($_POST['notas'])) {
    // El maestro solo puede cambiar sus propias asignaciones
    $guardar = $conexion->prepare("UPDATE asignar_materia
        SET unidad1 = ?, unidad2 = ?, unidad3 = ?, unidad4 = ?, calificacion = ?
        WHERE idasignar_materia = ? AND (? = 1 OR idprof = ?)");

    $errores = 0;
    foreach ($_POST['notas'] as $idAsignacion => $unidades) {
        $notas = [];
        $suma = 0;
        $cuantas = 0;
        $valido = is_array($unidades);

        for ($i = 1; $valido && $i <= 4; $i++) {
            $valor = isset($unidades['unidad' . $i]) ? trim($unidades['unidad' . $i]) : '';
            if ($valor === '') {
                $notas[] = null;          // sin calificación
            } elseif (is_numeric($valor) && $valor >= 0 && $valor <= 100) {
                $notas[] = (float) $valor;
                $suma += $valor;
                $cuantas++;
            } else {
                $valido = false;
            }
        }

        if (!$valido) {
            $errores++;
            continue;
        }

        // El promedio es de las unidades capturadas
        $promedio = $cuantas > 0 ? $suma / $cuantas : null;
        $idAsignacion = (int) $idAsignacion;
        $guardar->bind_param('dddddiii', $notas[0], $notas[1], $notas[2], $notas[3], $promedio, $idAsignacion, $admin, $profesor);
        $guardar->execute();
    }

    if ($errores > 0) {
        $mensaje = 'Hubo ' . $errores . ' fila(s) con calificaciones fuera de 0 a 100 que no se guardaron.';
        $clase = 'danger';
    } else {
        $mensaje = 'Calificaciones guardadas.';
    }
}

// El administrador ve todo y el maestro solo sus materias
$q = $conexion->prepare("SELECT am.idasignar_materia, a.matricula_al, a.nombre_al, a.apaterno_al, a.amaterno_al,
        m.descripcion_mat, am.unidad1, am.unidad2, am.unidad3, am.unidad4, am.calificacion
    FROM asignar_materia am
    JOIN alumnos a ON a.idalumn = am.idalumn
    JOIN materias m ON m.idmateria = am.idmateria
    WHERE (? = 1 OR am.idprof = ?)
    ORDER BY m.descripcion_mat, a.apaterno_al, a.nombre_al");
$q->bind_param('ii', $admin, $profesor);
$q->execute();
$asignaciones = $q->get_result();

encabezado('Captura de calificaciones');
?>
<a href="index.php" class="btn btn-secondary mb-3">Volver al menú</a>
<h2>Captura de calificaciones</h2>
<p class="text-muted">Escribe las calificaciones de cada unidad (0 a 100). El promedio se calcula solo al guardar.</p>

<?php if ($mensaje): ?>
    <div class="alert alert-<?= $clase ?>"><?= e($mensaje) ?></div>
<?php endif; ?>

<form method="post">
    <div class="card"><div class="card-body table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Matrícula</th><th>Alumno</th><th>Materia</th>
                    <th>Unidad 1</th><th>Unidad 2</th><th>Unidad 3</th><th>Unidad 4</th><th>Promedio</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($asignaciones->num_rows == 0): ?>
                    <tr><td colspan="8">Todavía no hay materias asignadas.</td></tr>
                <?php endif; ?>
                <?php while ($fila = $asignaciones->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($fila['matricula_al']) ?></td>
                        <td><?= e($fila['nombre_al'] . ' ' . $fila['apaterno_al'] . ' ' . $fila['amaterno_al']) ?></td>
                        <td><?= e($fila['descripcion_mat']) ?></td>
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                            <td>
                                <input class="form-control" type="number" min="0" max="100" step="0.01"
                                       name="notas[<?= $fila['idasignar_materia'] ?>][unidad<?= $i ?>]"
                                       value="<?= e($fila['unidad' . $i]) ?>">
                            </td>
                        <?php endfor; ?>
                        <td><?= e($fila['calificacion'] === null ? '-' : $fila['calificacion']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div></div>
    <button class="btn btn-primary mt-3">Guardar calificaciones</button>
</form>
<?php pie(); ?>
