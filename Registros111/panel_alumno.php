<?php
require 'funciones.php';
pedir_sesion();

// Esta página es solo para alumnos
if (!es_alumno()) {
    header('Location: index.php');
    exit;
}

$id = $_SESSION['idalumn'];
$mensaje = '';

// El alumno actualiza sus datos de contacto
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = post('nombre_al');
    $paterno = post('apaterno_al');
    $materno = post('amaterno_al');
    $telefono = post('tel_al');
    $domicilio = post('dom_al');

    if ($nombre == '' || $paterno == '') {
        $mensaje = 'El nombre y el apellido paterno son obligatorios.';
    } else {
        $q = $conexion->prepare("UPDATE alumnos SET nombre_al = ?, apaterno_al = ?, amaterno_al = ?, tel_al = ?, dom_al = ? WHERE idalumn = ?");
        $q->bind_param('sssssi', $nombre, $paterno, $materno, $telefono, $domicilio, $id);
        $q->execute();
        $mensaje = 'Datos actualizados.';
    }
}

$q = $conexion->prepare("SELECT * FROM alumnos WHERE idalumn = ?");
$q->bind_param('i', $id);
$q->execute();
$perfil = $q->get_result()->fetch_assoc();

$q = $conexion->prepare("SELECT m.descripcion_mat, CONCAT_WS(' ', p.nombre_prof, p.apaterno_prof) AS profesor,
        am.unidad1, am.unidad2, am.unidad3, am.unidad4, am.calificacion
    FROM asignar_materia am
    JOIN materias m ON m.idmateria = am.idmateria
    JOIN profesores p ON p.idprof = am.idprof
    WHERE am.idalumn = ?
    ORDER BY m.descripcion_mat");
$q->bind_param('i', $id);
$q->execute();
$materias = $q->get_result();

encabezado('Mi panel');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Mis datos y calificaciones</h1>
        <p class="text-muted mb-0">Matrícula: <strong><?= e($perfil['matricula_al']) ?></strong> · <?= e($perfil['mail_al']) ?></p>
    </div>
    <a href="consultas.php?tipo=boleta" class="btn btn-outline-primary btn-sm">Ver boleta para imprimir</a>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-info"><?= e($mensaje) ?></div>
<?php endif; ?>

<div class="card mb-4"><div class="card-body">
    <h2 class="h5">Mis datos personales</h2>
    <form method="post" class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Nombre(s)</label>
            <input class="form-control" name="nombre_al" maxlength="60" value="<?= e($perfil['nombre_al']) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Apellido paterno</label>
            <input class="form-control" name="apaterno_al" maxlength="60" value="<?= e($perfil['apaterno_al']) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Apellido materno</label>
            <input class="form-control" name="amaterno_al" maxlength="60" value="<?= e($perfil['amaterno_al']) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Teléfono</label>
            <input class="form-control" name="tel_al" maxlength="20" value="<?= e($perfil['tel_al']) ?>">
        </div>
        <div class="col-md-8">
            <label class="form-label">Domicilio</label>
            <input class="form-control" name="dom_al" maxlength="150" value="<?= e($perfil['dom_al']) ?>">
        </div>
        <div class="col-12"><button class="btn btn-principal">Guardar mis datos</button></div>
    </form>
</div></div>

<div class="card"><div class="card-body table-responsive">
    <h2 class="h5">Mis materias</h2>
    <?php if ($materias->num_rows == 0): ?>
        <p class="mb-0">Todavía no tienes materias inscritas.</p>
    <?php else: ?>
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Materia</th><th>Profesor</th>
                    <th>Unidad 1</th><th>Unidad 2</th><th>Unidad 3</th><th>Unidad 4</th><th>Promedio</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($m = $materias->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($m['descripcion_mat']) ?></td>
                        <td><?= e($m['profesor']) ?></td>
                        <td><?= e($m['unidad1'] === null ? '-' : $m['unidad1']) ?></td>
                        <td><?= e($m['unidad2'] === null ? '-' : $m['unidad2']) ?></td>
                        <td><?= e($m['unidad3'] === null ? '-' : $m['unidad3']) ?></td>
                        <td><?= e($m['unidad4'] === null ? '-' : $m['unidad4']) ?></td>
                        <td>
                            <?php if ($m['calificacion'] === null): ?>
                                Pendiente
                            <?php else: ?>
                                <span class="badge bg-<?= $m['calificacion'] >= 70 ? 'success' : 'danger' ?>"><?= e($m['calificacion']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div></div>
<?php pie(); ?>
