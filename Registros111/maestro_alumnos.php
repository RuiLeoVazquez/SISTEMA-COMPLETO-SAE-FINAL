<?php
require 'funciones.php';
pedir_personal();

// El maestro ve y modifica los datos de los alumnos de sus materias o grupos.
// El administrador ve a todos.
$admin = es_admin() ? 1 : 0;
$profesor = $_SESSION['idprof'];

$mensaje = '';
$clase = 'success';

// Guardar cambios de un alumno
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $idAlumno = (int) post('idalumn');

    $q = $conexion->prepare("UPDATE alumnos SET nombre_al = ?, apaterno_al = ?, amaterno_al = ?, dom_al = ?, mail_al = ?, tel_al = ?
        WHERE idalumn = ? AND (? = 1 OR idalumn IN
            (SELECT idalumn FROM asignar_materia WHERE idprof = ?
             UNION SELECT idalumn FROM asignar_grupo WHERE idprof = ?))");
    $nombre = post('nombre_al');
    $paterno = post('apaterno_al');
    $materno = post('amaterno_al');
    $domicilio = post('dom_al');
    $correo = post('mail_al');
    $telefono = post('tel_al');

    if ($nombre == '' || $paterno == '' || $correo == '') {
        $mensaje = 'Nombre, apellido paterno y correo son obligatorios.';
        $clase = 'danger';
    } else {
        $q->bind_param('ssssssiiii', $nombre, $paterno, $materno, $domicilio, $correo, $telefono,
            $idAlumno, $admin, $profesor, $profesor);
        $q->execute();
        $mensaje = 'Datos del alumno actualizados.';
    }
}

// Lista de alumnos permitidos
$q = $conexion->prepare("SELECT * FROM alumnos
    WHERE (? = 1 OR idalumn IN
        (SELECT idalumn FROM asignar_materia WHERE idprof = ?
         UNION SELECT idalumn FROM asignar_grupo WHERE idprof = ?))
    ORDER BY apaterno_al, nombre_al");
$q->bind_param('iii', $admin, $profesor, $profesor);
$q->execute();
$alumnos = $q->get_result();

// Alumno que se va a editar (debe estar en la lista de arriba)
$editar = null;
if (isset($_GET['editar'])) {
    $alumnos->data_seek(0);
    while ($fila = $alumnos->fetch_assoc()) {
        if ($fila['idalumn'] == (int) $_GET['editar']) {
            $editar = $fila;
        }
    }
    $alumnos->data_seek(0);
}

encabezado('Mis alumnos');
?>
<a href="index.php" class="btn btn-secondary mb-3">Volver al menú</a>
<h1 class="h3">Mis alumnos</h1>
<p class="text-muted">Alumnos inscritos en tus materias o grupos. Aquí puedes actualizar sus datos.</p>

<?php if ($mensaje): ?>
    <div class="alert alert-<?= $clase ?>"><?= e($mensaje) ?></div>
<?php endif; ?>

<?php if ($editar): ?>
    <div class="card mb-4"><div class="card-body">
        <h2 class="h5">Editar alumno: <?= e($editar['matricula_al']) ?></h2>
        <form method="post" action="maestro_alumnos.php" class="row g-3">
            <input type="hidden" name="idalumn" value="<?= $editar['idalumn'] ?>">
            <div class="col-md-4">
                <label class="form-label">Nombre(s)</label>
                <input class="form-control" name="nombre_al" value="<?= e($editar['nombre_al']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Apellido paterno</label>
                <input class="form-control" name="apaterno_al" value="<?= e($editar['apaterno_al']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Apellido materno</label>
                <input class="form-control" name="amaterno_al" value="<?= e($editar['amaterno_al']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Correo</label>
                <input type="email" class="form-control" name="mail_al" value="<?= e($editar['mail_al']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Teléfono</label>
                <input class="form-control" name="tel_al" value="<?= e($editar['tel_al']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Domicilio</label>
                <input class="form-control" name="dom_al" value="<?= e($editar['dom_al']) ?>">
            </div>
            <div class="col-12">
                <button class="btn btn-success">Guardar</button>
                <a href="maestro_alumnos.php" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div></div>
<?php endif; ?>

<div class="card"><div class="card-body table-responsive">
    <?php if ($alumnos->num_rows == 0): ?>
        <p class="mb-0">Todavía no tienes alumnos asignados.</p>
    <?php else: ?>
        <table class="table table-hover align-middle">
            <thead class="table-dark">
                <tr><th>Matrícula</th><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Estatus</th><th></th></tr>
            </thead>
            <tbody>
                <?php while ($al = $alumnos->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($al['matricula_al']) ?></td>
                        <td><?= e($al['nombre_al'] . ' ' . $al['apaterno_al'] . ' ' . $al['amaterno_al']) ?></td>
                        <td><?= e($al['mail_al']) ?></td>
                        <td><?= e($al['tel_al']) ?></td>
                        <td><?= e($al['estatus_al']) ?></td>
                        <td><a href="maestro_alumnos.php?editar=<?= $al['idalumn'] ?>" class="btn btn-sm btn-primary">Modificar</a></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div></div>
<?php pie(); ?>
