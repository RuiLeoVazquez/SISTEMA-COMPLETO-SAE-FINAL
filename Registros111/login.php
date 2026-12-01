<?php
require 'funciones.php';

// Cerrar sesión
if (isset($_GET['salir'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

// Si ya inició sesión se va directo al menú
if ($bd_disponible && isset($_SESSION['id_user']) && buscar_cuenta('id_user', $_SESSION['id_user'])) {
    header('Location: index.php');
    exit;
}

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $bd_disponible) {
    $usuario = strtolower(post('usuario'));
    $clave = isset($_POST['clave']) ? $_POST['clave'] : '';

    $cuenta = buscar_cuenta('nombreuser', $usuario);

    if ($cuenta && password_verify($clave, $cuenta['pwuser'])) {
        session_regenerate_id(true);
        iniciar_sesion($cuenta);
        header('Location: index.php');
        exit;
    }
    $mensaje = 'Correo o contraseña incorrectos, o tu cuenta todavía no está activa.';
}

encabezado('Iniciar sesión');
?>
<div class="text-center mb-4">
    <h1 class="h3 fw-bold">Sistema de Administración Escolar</h1>
    <p class="text-muted">Entra con tu correo y contraseña</p>
</div>

<?php if (!$bd_disponible): ?>
    <div class="alert alert-warning mx-auto acceso">
        <strong>Base de datos fuera de servicio.</strong> Inicia MySQL en XAMPP y recarga la página.
    </div>
<?php else: ?>
    <div class="card mx-auto acceso">
        <div class="card-body p-4">
            <?php if ($mensaje): ?>
                <div class="alert alert-danger"><?= e($mensaje) ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <label class="form-label" for="usuario">Correo electrónico</label>
                    <input id="usuario" name="usuario" type="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="clave">Contraseña</label>
                    <input id="clave" name="clave" type="password" class="form-control" required>
                </div>
                <button class="btn btn-principal w-100">Entrar</button>
            </form>

            <hr>
            <p class="small mb-0">¿Eres alumno nuevo? <a href="registro.php">Solicita tu registro</a></p>
        </div>
    </div>
<?php endif; ?>
<?php pie(); ?>
