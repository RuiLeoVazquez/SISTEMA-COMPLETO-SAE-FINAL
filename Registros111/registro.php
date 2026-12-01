<?php
require 'funciones.php';

// Un alumno nuevo pide su cuenta. Queda PENDIENTE hasta que el administrador la active.
if (!$bd_disponible) {
    exit('Inicia MySQL en XAMPP y vuelve a abrir esta página.');
}

$mensaje = '';
$clase = 'danger';
$d = [];   // datos escritos, para no borrar el formulario si hay error

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach (['matricula', 'nombre', 'paterno', 'materno', 'correo', 'telefono', 'domicilio'] as $campo) {
        $d[$campo] = post($campo);
    }
    $d['correo'] = strtolower($d['correo']);
    $clave = isset($_POST['clave']) ? $_POST['clave'] : '';
    $confirmar = isset($_POST['confirmar']) ? $_POST['confirmar'] : '';

    if ($d['matricula'] == '' || $d['nombre'] == '' || $d['paterno'] == '') {
        $mensaje = 'Escribe tu matrícula, nombre y apellido paterno.';
    } elseif (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'El correo no es válido.';
    } elseif (strlen($clave) < 10) {
        $mensaje = 'La contraseña debe tener al menos 10 caracteres.';
    } elseif ($clave != $confirmar) {
        $mensaje = 'Las contraseñas no coinciden.';
    } else {
        try {
            $conexion->begin_transaction();

            $consulta = $conexion->prepare("INSERT INTO alumnos (matricula_al, nombre_al, apaterno_al, amaterno_al, mail_al, tel_al, dom_al)
                                            VALUES (?, ?, ?, ?, ?, ?, ?)");
            $consulta->bind_param('sssssss', $d['matricula'], $d['nombre'], $d['paterno'], $d['materno'],
                $d['correo'], $d['telefono'], $d['domicilio']);
            $consulta->execute();

            crear_cuenta('alumno', $d['correo'], $clave, $conexion->insert_id, 'PENDIENTE');
            $conexion->commit();

            $mensaje = 'Registro enviado. El administrador debe activar tu cuenta para que puedas entrar.';
            $clase = 'success';
            $d = [];
        } catch (Exception $e) {
            $conexion->rollback();
            $mensaje = 'No se pudo guardar. Puede que la matrícula o el correo ya estén registrados.';
        }
    }
}

encabezado('Registro de alumno');
?>
<a class="btn btn-secondary btn-sm mb-3" href="login.php">Volver</a>
<div class="card"><div class="card-body p-4">
    <h1 class="h3">Registro de alumno</h1>
    <p class="text-muted">Llena tus datos. Podrás entrar cuando el administrador active tu cuenta.</p>

    <?php if ($mensaje): ?>
        <div class="alert alert-<?= $clase ?>"><?= e($mensaje) ?></div>
    <?php endif; ?>

    <form method="post" class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Matrícula</label>
            <input class="form-control" name="matricula" maxlength="20" value="<?= e($d['matricula'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Nombre(s)</label>
            <input class="form-control" name="nombre" maxlength="60" value="<?= e($d['nombre'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Apellido paterno</label>
            <input class="form-control" name="paterno" maxlength="60" value="<?= e($d['paterno'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Apellido materno</label>
            <input class="form-control" name="materno" maxlength="60" value="<?= e($d['materno'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Correo electrónico</label>
            <input class="form-control" type="email" name="correo" maxlength="100" value="<?= e($d['correo'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Teléfono</label>
            <input class="form-control" name="telefono" maxlength="20" value="<?= e($d['telefono'] ?? '') ?>">
        </div>
        <div class="col-12">
            <label class="form-label">Domicilio</label>
            <input class="form-control" name="domicilio" maxlength="150" value="<?= e($d['domicilio'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Contraseña (mínimo 10 caracteres)</label>
            <input class="form-control" type="password" name="clave" minlength="10" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Confirmar contraseña</label>
            <input class="form-control" type="password" name="confirmar" minlength="10" required>
        </div>
        <div class="col-12"><button class="btn btn-principal">Enviar registro</button></div>
    </form>
</div></div>
<?php pie(); ?>
