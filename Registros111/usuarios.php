<?php
require 'funciones.php';
pedir_admin();

$mensaje = '';
$clase = 'success';
$clave = '';   // contraseña generada que se muestra una sola vez

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = post('accion');
    $idUser = (int) post('id_user');
    $propia = ($idUser == $_SESSION['id_user']);   // no se puede bloquear ni borrar la cuenta propia

    try {
        if ($accion == 'crear') {
            // Crear acceso a un alumno o profesor ya registrado (llega "alumno-5" o "maestro-2")
            list($rol, $persona) = explode('-', post('persona') . '-0');
            $persona = (int) $persona;

            if ($rol == 'alumno') {
                $q = $conexion->prepare("SELECT mail_al AS correo FROM alumnos WHERE idalumn = ?");
            } else {
                $rol = 'maestro';
                $q = $conexion->prepare("SELECT mail_prof AS correo FROM profesores WHERE idprof = ?");
            }
            $q->bind_param('i', $persona);
            $q->execute();
            $perfil = $q->get_result()->fetch_assoc();

            if (!$perfil) {
                $mensaje = 'Selecciona una persona.';
                $clase = 'danger';
            } else {
                $clave = clave_nueva();
                crear_cuenta($rol, strtolower($perfil['correo']), $clave, $persona, 'ALTA');
                $mensaje = 'Cuenta creada para ' . $perfil['correo'] . '.';
            }
        } elseif ($accion == 'crear_admin') {
            $correo = strtolower(post('correo_admin'));
            $claveAdmin = isset($_POST['clave_admin']) ? $_POST['clave_admin'] : '';

            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $mensaje = 'El correo no es válido.';
                $clase = 'danger';
            } elseif (strlen($claveAdmin) < 10) {
                $mensaje = 'La contraseña debe tener al menos 10 caracteres.';
                $clase = 'danger';
            } else {
                $hash = password_hash($claveAdmin, PASSWORD_DEFAULT);
                $q = $conexion->prepare("INSERT INTO usuarios (nombreuser, pwuser, puesto, status_user) VALUES (?, ?, 'administrador', 'ALTA')");
                $q->bind_param('ss', $correo, $hash);
                $q->execute();
                $mensaje = 'Administrador creado: ' . $correo;
            }
        } elseif ($accion == 'estado' && !$propia) {
            // Activar (solicitudes pendientes) o bloquear
            $estado = post('estado') == 'ALTA' ? 'ALTA' : 'BAJA';
            $q = $conexion->prepare("UPDATE usuarios SET status_user = ? WHERE id_user = ?");
            $q->bind_param('si', $estado, $idUser);
            $q->execute();
            $mensaje = 'Estado de la cuenta actualizado.';
        } elseif ($accion == 'clave') {
            $clave = clave_nueva();
            $hash = password_hash($clave, PASSWORD_DEFAULT);
            $q = $conexion->prepare("UPDATE usuarios SET pwuser = ? WHERE id_user = ?");
            $q->bind_param('si', $hash, $idUser);
            $q->execute();
            $mensaje = 'Contraseña cambiada.';
        } elseif ($accion == 'eliminar' && !$propia) {
            $q = $conexion->prepare("DELETE FROM usuarios WHERE id_user = ?");
            $q->bind_param('i', $idUser);
            $q->execute();
            $mensaje = 'Cuenta eliminada.';
        }
    } catch (Exception $e) {
        $mensaje = 'No se pudo hacer el cambio (puede que el correo ya tenga una cuenta).';
        $clase = 'danger';
        $clave = '';
    }
}

// Alumnos y profesores que todavía no tienen cuenta
$sinCuenta = $conexion->query("
    SELECT CONCAT('alumno-', a.idalumn) AS valor, CONCAT('Alumno: ', a.nombre_al, ' ', a.apaterno_al, ' (', a.mail_al, ')') AS texto
    FROM alumnos a LEFT JOIN usuarios u ON u.idalumn = a.idalumn
    WHERE a.estatus_al = 'ALTA' AND u.id_user IS NULL
    UNION ALL
    SELECT CONCAT('maestro-', p.idprof), CONCAT('Profesor: ', p.nombre_prof, ' ', p.apaterno_prof, ' (', p.mail_prof, ')')
    FROM profesores p LEFT JOIN usuarios u ON u.idprof = p.idprof
    WHERE p.estatus_prof = 'ALTA' AND u.id_user IS NULL
    ORDER BY texto");

// Todas las cuentas (las pendientes primero)
$cuentas = $conexion->query("
    SELECT u.id_user, u.nombreuser, u.puesto, u.status_user,
        CASE WHEN a.idalumn IS NOT NULL THEN CONCAT_WS(' ', a.nombre_al, a.apaterno_al)
             WHEN p.idprof IS NOT NULL THEN CONCAT_WS(' ', p.nombre_prof, p.apaterno_prof)
             ELSE 'Administrador' END AS nombre
    FROM usuarios u
    LEFT JOIN alumnos a ON a.idalumn = u.idalumn
    LEFT JOIN profesores p ON p.idprof = u.idprof
    ORDER BY (u.status_user = 'PENDIENTE') DESC, u.id_user DESC");

encabezado('Cuentas y solicitudes');
?>
<a href="index.php" class="btn btn-secondary mb-3">Volver al menú</a>
<h1 class="h3">Cuentas y solicitudes</h1>

<?php if ($mensaje): ?>
    <div class="alert alert-<?= $clase ?>">
        <?= e($mensaje) ?>
        <?php if ($clave): ?>
            <div>Contraseña: <code class="fs-6"><?= e($clave) ?></code> (anótala, no se vuelve a mostrar)</div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="h5">Crear acceso a un alumno o profesor</h2>
            <p class="text-muted small">Primero regístralo en el catálogo; aquí se le crea su cuenta con su correo.</p>
            <?php if ($sinCuenta->num_rows == 0): ?>
                <p class="mb-0">Todos los registrados ya tienen cuenta.</p>
            <?php else: ?>
                <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="accion" value="crear">
                    <select name="persona" class="form-select" required>
                        <?php while ($fila = $sinCuenta->fetch_assoc()): ?>
                            <option value="<?= e($fila['valor']) ?>"><?= e($fila['texto']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <button class="btn btn-primary">Crear</button>
                </form>
            <?php endif; ?>
        </div></div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="h5">Nuevo administrador</h2>
            <form method="post" class="row g-2">
                <input type="hidden" name="accion" value="crear_admin">
                <div class="col-md-6">
                    <input type="email" name="correo_admin" class="form-control" placeholder="Correo" required>
                </div>
                <div class="col-md-6">
                    <input type="password" name="clave_admin" class="form-control" placeholder="Contraseña (mín. 10)" minlength="10" required>
                </div>
                <div class="col-12"><button class="btn btn-warning">Crear administrador</button></div>
            </form>
        </div></div>
    </div>
</div>

<div class="card"><div class="card-body table-responsive">
    <h2 class="h5">Cuentas</h2>
    <table class="table table-hover align-middle">
        <thead class="table-dark">
            <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr>
        </thead>
        <tbody>
            <?php while ($c = $cuentas->fetch_assoc()): ?>
                <?php $propia = ($c['id_user'] == $_SESSION['id_user']); ?>
                <tr>
                    <td><?= e($c['nombre']) ?></td>
                    <td><?= e($c['nombreuser']) ?></td>
                    <td><?= e(ucfirst($c['puesto'])) ?><?= $propia ? ' (tú)' : '' ?></td>
                    <td>
                        <?php if ($c['status_user'] == 'ALTA'): ?>
                            <span class="badge bg-success">Activa</span>
                        <?php elseif ($c['status_user'] == 'PENDIENTE'): ?>
                            <span class="badge bg-warning text-dark">Pendiente</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Bloqueada</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <?php if (!$propia): ?>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="accion" value="estado">
                                <input type="hidden" name="id_user" value="<?= $c['id_user'] ?>">
                                <?php if ($c['status_user'] == 'ALTA'): ?>
                                    <input type="hidden" name="estado" value="BAJA">
                                    <button class="btn btn-sm btn-outline-warning">Bloquear</button>
                                <?php else: ?>
                                    <input type="hidden" name="estado" value="ALTA">
                                    <button class="btn btn-sm btn-outline-success">Activar</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>

                        <form method="post" class="d-inline" onsubmit="return confirm('¿Cambiar la contraseña de esta cuenta?')">
                            <input type="hidden" name="accion" value="clave">
                            <input type="hidden" name="id_user" value="<?= $c['id_user'] ?>">
                            <button class="btn btn-sm btn-outline-secondary">Nueva contraseña</button>
                        </form>

                        <?php if (!$propia): ?>
                            <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar esta cuenta?')">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id_user" value="<?= $c['id_user'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div></div>
<?php pie(); ?>
