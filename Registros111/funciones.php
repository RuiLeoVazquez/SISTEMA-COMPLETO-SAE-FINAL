<?php
// Funciones que se usan en todas las paginas: sesion, permisos y diseño.

require_once __DIR__ . '/conexion.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Escapa el texto para mostrarlo en HTML
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Dato de un formulario sin espacios de mas
function post($campo)
{
    if (isset($_POST[$campo]) && is_string($_POST[$campo])) {
        return trim($_POST[$campo]);
    }
    return '';
}

// ---------- Sesion y permisos ----------

// Busca una cuenta activa. $columna es 'id_user' o 'nombreuser'
function buscar_cuenta($columna, $valor)
{
    global $conexion;
    $sql = "SELECT u.* FROM usuarios u
            LEFT JOIN alumnos a ON a.idalumn = u.idalumn
            LEFT JOIN profesores p ON p.idprof = u.idprof
            WHERE u.$columna = ? AND u.status_user = 'ALTA'
            AND (a.idalumn IS NULL OR a.estatus_al = 'ALTA')
            AND (p.idprof IS NULL OR p.estatus_prof = 'ALTA')";
    $consulta = $conexion->prepare($sql);
    $consulta->bind_param('s', $valor);
    $consulta->execute();
    return $consulta->get_result()->fetch_assoc();
}

// Guarda los datos de la cuenta en la sesion
function iniciar_sesion($cuenta)
{
    $_SESSION['id_user'] = $cuenta['id_user'];
    $_SESSION['usuario'] = $cuenta['nombreuser'];
    $_SESSION['rol'] = $cuenta['puesto'];
    $_SESSION['idalumn'] = (int) $cuenta['idalumn'];
    $_SESSION['idprof'] = (int) $cuenta['idprof'];
}

// Si no hay sesion valida manda al login
function pedir_sesion()
{
    global $bd_disponible;
    $cuenta = null;
    if ($bd_disponible && isset($_SESSION['id_user'])) {
        $cuenta = buscar_cuenta('id_user', $_SESSION['id_user']);
    }
    if (!$cuenta) {
        $_SESSION = [];
        header('Location: login.php');
        exit;
    }
    iniciar_sesion($cuenta);
}

function es_admin()
{
    return $_SESSION['rol'] == 'administrador';
}

function es_maestro()
{
    return $_SESSION['rol'] == 'maestro';
}

function es_alumno()
{
    return $_SESSION['rol'] == 'alumno';
}

function sin_permiso()
{
    http_response_code(403);
    exit('Tu cuenta no tiene acceso a esta seccion.');
}

// Solo administrador
function pedir_admin()
{
    pedir_sesion();
    if (!es_admin()) {
        sin_permiso();
    }
}

// Administrador o maestro
function pedir_personal()
{
    pedir_sesion();
    if (es_alumno()) {
        sin_permiso();
    }
}

// Crea la cuenta de un alumno o de un maestro
function crear_cuenta($rol, $correo, $clave, $id, $estado)
{
    global $conexion;
    $idalumn = ($rol == 'alumno') ? $id : null;
    $idprof = ($rol == 'maestro') ? $id : null;
    $hash = password_hash($clave, PASSWORD_DEFAULT);

    $consulta = $conexion->prepare("INSERT INTO usuarios (nombreuser, pwuser, puesto, idalumn, idprof, status_user)
                                    VALUES (?, ?, ?, ?, ?, ?)");
    $consulta->bind_param('sssiis', $correo, $hash, $rol, $idalumn, $idprof, $estado);
    $consulta->execute();
}

// Contraseña al azar de 10 caracteres
function clave_nueva()
{
    return bin2hex(random_bytes(5));
}

// ---------- Diseño ----------

function encabezado($titulo)
{
    $sesion = isset($_SESSION['id_user']);
    ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> | Sistema Escolar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/estilos.css" rel="stylesheet">
</head>
<body>
<header class="barra text-white">
    <nav class="container d-flex justify-content-between align-items-center py-3">
        <a class="text-white text-decoration-none fw-bold fs-5" href="index.php">Sistema Escolar</a>
        <?php if ($sesion): ?>
            <div>
                <span class="me-3 small"><?= e($_SESSION['usuario']) ?> (<?= e($_SESSION['rol']) ?>)</span>
                <a class="btn btn-outline-light btn-sm" href="login.php?salir=1">Cerrar sesión</a>
            </div>
        <?php endif; ?>
    </nav>
</header>
<main class="container py-4">
<?php
}

function pie()
{
    echo '</main><footer class="text-center text-muted small py-3 d-print-none">Sistema Escolar</footer></body></html>';
}

// Muestra el resultado de una consulta en una tabla.
// Los encabezados salen de los AS del SELECT.
function mostrar_tabla($resultado)
{
    $columnas = $resultado->fetch_fields();
    ?>
    <div class="card"><div class="card-body table-responsive">
        <table class="table table-striped table-bordered mb-0">
            <thead class="table-dark">
                <tr>
                    <?php foreach ($columnas as $columna): ?>
                        <th><?= e($columna->name) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <?php foreach ($fila as $valor): ?>
                            <td><?= e($valor === null ? 'Sin capturar' : $valor) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div></div>
    <button onclick="print()" class="btn btn-primary mt-3 d-print-none">Imprimir</button>
    <?php
}
