<?php
require 'funciones.php';

// Asignar grupo (admin o maestro) o asignar materia (solo admin)
$tipo = (isset($_GET['tipo']) && $_GET['tipo'] == 'materia') ? 'materia' : 'grupo';

if ($tipo == 'materia') {
    pedir_admin();
} else {
    pedir_personal();
}

$mensaje = '';
$clase = 'success';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $alumno = (int) post('alumno');
    $elegido = (int) post('elegido');   // el grupo o la materia
    // El maestro se asigna a sí mismo, el administrador elige al profesor
    $profesor = es_admin() ? (int) post('profesor') : $_SESSION['idprof'];

    if ($tipo == 'grupo') {
        $sql = 'INSERT INTO asignar_grupo (idgrupo, idalumn, idprof) VALUES (?, ?, ?)';
    } else {
        $sql = 'INSERT INTO asignar_materia (idmateria, idalumn, idprof) VALUES (?, ?, ?)';
    }

    try {
        $q = $conexion->prepare($sql);
        $q->bind_param('iii', $elegido, $alumno, $profesor);
        $q->execute();
        $mensaje = 'Asignación guardada.';
    } catch (Exception $e) {
        $mensaje = 'No se pudo guardar. Revisa que el alumno no tenga ya esa asignación.';
        $clase = 'danger';
    }
}

$alumnos = $conexion->query("SELECT idalumn, matricula_al, nombre_al, apaterno_al FROM alumnos WHERE estatus_al = 'ALTA' ORDER BY nombre_al");
$profesores = $conexion->query("SELECT idprof, nombre_prof, apaterno_prof FROM profesores WHERE estatus_prof = 'ALTA' ORDER BY nombre_prof");

if ($tipo == 'grupo') {
    $opciones = $conexion->query("SELECT idgrupo AS id, descripcion_grupo AS nombre FROM grupos WHERE estatus_grupo = 'ALTA' ORDER BY nombre");
} else {
    $opciones = $conexion->query("SELECT idmateria AS id, descripcion_mat AS nombre FROM materias WHERE estatus_mat = 'ACTIVA' ORDER BY nombre");
}

encabezado('Asignar ' . $tipo);
?>
<a href="index.php" class="btn btn-secondary mb-3">Volver al menú</a>

<?php if (es_admin()): ?>
    <ul class="nav nav-pills mb-3">
        <li class="nav-item"><a class="nav-link <?= $tipo == 'grupo' ? 'active' : '' ?>" href="asignar.php?tipo=grupo">Asignar grupo</a></li>
        <li class="nav-item"><a class="nav-link <?= $tipo == 'materia' ? 'active' : '' ?>" href="asignar.php?tipo=materia">Asignar materia</a></li>
    </ul>
<?php endif; ?>

<div class="card"><div class="card-body">
    <h2>Asignar <?= $tipo ?></h2>

    <?php if ($mensaje): ?>
        <div class="alert alert-<?= $clase ?>"><?= e($mensaje) ?></div>
    <?php endif; ?>

    <form method="post">
        <label class="form-label mt-2">Alumno</label>
        <select name="alumno" class="form-select" required>
            <option value="">Selecciona</option>
            <?php while ($fila = $alumnos->fetch_assoc()): ?>
                <option value="<?= $fila['idalumn'] ?>"><?= e($fila['matricula_al'] . ' - ' . $fila['nombre_al'] . ' ' . $fila['apaterno_al']) ?></option>
            <?php endwhile; ?>
        </select>

        <label class="form-label mt-2"><?= ucfirst($tipo) ?></label>
        <select name="elegido" class="form-select" required>
            <option value="">Selecciona</option>
            <?php while ($fila = $opciones->fetch_assoc()): ?>
                <option value="<?= $fila['id'] ?>"><?= e($fila['nombre']) ?></option>
            <?php endwhile; ?>
        </select>

        <?php if (es_admin()): ?>
            <label class="form-label mt-2">Profesor</label>
            <select name="profesor" class="form-select" required>
                <option value="">Selecciona</option>
                <?php while ($fila = $profesores->fetch_assoc()): ?>
                    <option value="<?= $fila['idprof'] ?>"><?= e($fila['nombre_prof'] . ' ' . $fila['apaterno_prof']) ?></option>
                <?php endwhile; ?>
            </select>
        <?php endif; ?>

        <button class="btn btn-success mt-3">Guardar asignación</button>
    </form>
</div></div>
<?php pie(); ?>
