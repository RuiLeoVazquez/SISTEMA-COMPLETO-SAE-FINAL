<?php
require 'funciones.php';
pedir_sesion();

// El alumno tiene su propio panel
if (es_alumno()) {
    header('Location: panel_alumno.php');
    exit;
}

// Menú: titulo de la sección => [texto del enlace => archivo]
$menu = [];

if (es_admin()) {
    $menu['Administración'] = [
        'Cuentas y solicitudes' => 'usuarios.php',
        'Alumnos' => 'catalogo.php?tipo=alumnos',
        'Profesores' => 'catalogo.php?tipo=profesores',
        'Materias' => 'catalogo.php?tipo=materias',
        'Grupos' => 'catalogo.php?tipo=grupos',
        'Asignar grupo' => 'asignar.php?tipo=grupo',
        'Asignar materia' => 'asignar.php?tipo=materia',
    ];
    $menu['Listados generales'] = [
        'Alumnos' => 'consultas.php?tipo=lista_alumnos',
        'Alumnos dados de baja' => 'consultas.php?tipo=alumnos_baja',
        'Profesores' => 'consultas.php?tipo=lista_profesores',
        'Materias' => 'consultas.php?tipo=lista_materias',
        'Grupos' => 'consultas.php?tipo=lista_grupos',
        'Boletas generales' => 'consultas.php?tipo=boletas',
    ];
} else {
    $menu['Mis alumnos'] = [
        'Ver y actualizar datos de mis alumnos' => 'maestro_alumnos.php',
        'Asignar alumno a un grupo' => 'asignar.php?tipo=grupo',
    ];
}

$menu['Calificaciones'] = [
    'Captura de calificaciones' => 'calificaciones.php',
];

$menu['Reportes'] = [
    'Alumnos por grupo' => 'consultas.php?tipo=alumnos_grupo',
    'Materias por alumno' => 'consultas.php?tipo=materias_alumno',
    'Calificaciones por materia y grupo' => 'consultas.php?tipo=calificaciones',
    'Boleta de calificaciones' => 'consultas.php?tipo=boleta',
];

encabezado('Menú principal');
?>
<h1 class="h3 fw-bold">Menú de <?= es_admin() ? 'administrador' : 'maestro' ?></h1>
<p class="text-muted">Sesión iniciada como <strong><?= e($_SESSION['usuario']) ?></strong></p>

<?php foreach ($menu as $seccion => $enlaces): ?>
    <h2 class="h5 mt-4 mb-3 text-secondary"><?= e($seccion) ?></h2>
    <div class="row g-3">
        <?php foreach ($enlaces as $texto => $archivo): ?>
            <div class="col-md-6 col-lg-4">
                <a class="card enlace-menu h-100 p-3 d-flex justify-content-center" href="<?= e($archivo) ?>">
                    <?= e($texto) ?>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
<?php pie(); ?>
