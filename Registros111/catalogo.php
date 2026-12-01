<?php
require 'funciones.php';
pedir_admin();

// Catálogos: alumnos, profesores, materias y grupos (agregar, editar y eliminar)
$catalogos = [
    'alumnos' => [
        'titulo' => 'Alumnos',
        'tabla' => 'alumnos',
        'id' => 'idalumn',
        'campos' => [
            'matricula_al' => 'Matrícula',
            'nombre_al' => 'Nombre',
            'apaterno_al' => 'Apellido paterno',
            'amaterno_al' => 'Apellido materno',
            'dom_al' => 'Domicilio',
            'mail_al' => 'Correo electrónico',
            'tel_al' => 'Teléfono',
            'estatus_al' => 'Estatus',
        ],
        'opciones' => ['estatus_al' => ['ALTA', 'BAJA']],
    ],
    'profesores' => [
        'titulo' => 'Profesores',
        'tabla' => 'profesores',
        'id' => 'idprof',
        'campos' => [
            'nocontrol_prof' => 'Número de control',
            'nombre_prof' => 'Nombre',
            'apaterno_prof' => 'Apellido paterno',
            'amaterno_prof' => 'Apellido materno',
            'dom_prof' => 'Domicilio',
            'mail_prof' => 'Correo electrónico',
            'tel_prof' => 'Teléfono',
            'estatus_prof' => 'Estatus',
        ],
        'opciones' => ['estatus_prof' => ['ALTA', 'BAJA']],
    ],
    'materias' => [
        'titulo' => 'Materias',
        'tabla' => 'materias',
        'id' => 'idmateria',
        'campos' => [
            'descripcion_mat' => 'Descripción',
            'estatus_mat' => 'Estatus',
        ],
        'opciones' => ['estatus_mat' => ['ACTIVA', 'INACTIVA']],
    ],
    'grupos' => [
        'titulo' => 'Grupos',
        'tabla' => 'grupos',
        'id' => 'idgrupo',
        'campos' => [
            'descripcion_grupo' => 'Descripción del grupo',
            'estatus_grupo' => 'Estatus',
        ],
        'opciones' => ['estatus_grupo' => ['ALTA', 'BAJA']],
    ],
];

// Qué catálogo se está usando (por defecto alumnos)
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : 'alumnos';
if (!isset($catalogos[$tipo])) {
    $tipo = 'alumnos';
}
$cat = $catalogos[$tipo];
$tabla = $cat['tabla'];
$id = $cat['id'];

$mensaje = '';
$clase = 'success';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = post('accion');
    $valorId = (int) post('id');

    try {
        if ($accion == 'eliminar') {
            $q = $conexion->prepare("DELETE FROM $tabla WHERE $id = ?");
            $q->bind_param('i', $valorId);
            $q->execute();
            $mensaje = 'Registro eliminado.';
        } else {
            // Se leen todos los campos del formulario
            $valores = [];
            foreach ($cat['campos'] as $campo => $nombre) {
                $valores[] = post($campo);
            }
            $columnas = array_keys($cat['campos']);
            $tipos = str_repeat('s', count($valores));

            if ($valorId > 0) {
                // Editar
                $sql = "UPDATE $tabla SET " . implode(' = ?, ', $columnas) . " = ? WHERE $id = ?";
                $valores[] = $valorId;
                $q = $conexion->prepare($sql);
                $q->bind_param($tipos . 'i', ...$valores);
                $mensaje = 'Registro actualizado.';
            } else {
                // Agregar
                $marcas = implode(', ', array_fill(0, count($valores), '?'));
                $sql = "INSERT INTO $tabla (" . implode(', ', $columnas) . ") VALUES ($marcas)";
                $q = $conexion->prepare($sql);
                $q->bind_param($tipos, ...$valores);
                $mensaje = 'Registro agregado.';
            }
            $q->execute();
        }
    } catch (Exception $e) {
        $mensaje = 'No se pudo guardar. Revisa que no esté repetido o que no tenga datos relacionados.';
        $clase = 'danger';
    }
}

// Registro que se va a editar
$editar = null;
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    $q = $conexion->prepare("SELECT * FROM $tabla WHERE $id = ?");
    $q->bind_param('i', $idEditar);
    $q->execute();
    $editar = $q->get_result()->fetch_assoc();
}

$registros = $conexion->query("SELECT * FROM $tabla ORDER BY $id DESC");

encabezado('Catálogo de ' . $cat['titulo']);
?>
<a href="index.php" class="btn btn-secondary mb-3">Volver al menú</a>
<h1 class="h3">Catálogo de <?= e($cat['titulo']) ?></h1>

<ul class="nav nav-pills mb-3">
    <?php foreach ($catalogos as $clave => $datos): ?>
        <li class="nav-item">
            <a class="nav-link <?= $clave == $tipo ? 'active' : '' ?>" href="catalogo.php?tipo=<?= $clave ?>"><?= e($datos['titulo']) ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($mensaje): ?>
    <div class="alert alert-<?= $clase ?>"><?= e($mensaje) ?></div>
<?php endif; ?>

<?php if ($tipo == 'alumnos' || $tipo == 'profesores'): ?>
    <p class="text-muted small">Después de registrar a la persona, crea su acceso en <a href="usuarios.php">Cuentas y solicitudes</a>.</p>
<?php endif; ?>

<div class="card mb-4"><div class="card-body">
    <h4><?= $editar ? 'Editar registro' : 'Agregar registro' ?></h4>
    <form method="post" action="catalogo.php?tipo=<?= $tipo ?>" class="row g-3">
        <input type="hidden" name="id" value="<?= $editar ? e($editar[$id]) : 0 ?>">

        <?php foreach ($cat['campos'] as $campo => $nombre): ?>
            <?php $actual = $editar ? $editar[$campo] : ''; ?>
            <div class="col-md-6">
                <label class="form-label"><?= e($nombre) ?></label>
                <?php if (isset($cat['opciones'][$campo])): ?>
                    <select class="form-select" name="<?= $campo ?>">
                        <?php foreach ($cat['opciones'][$campo] as $opcion): ?>
                            <option <?= $actual == $opcion ? 'selected' : '' ?>><?= $opcion ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input class="form-control" name="<?= $campo ?>" value="<?= e($actual) ?>"
                           type="<?= strpos($campo, 'mail_') === 0 ? 'email' : 'text' ?>" required>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="col-12">
            <button class="btn btn-principal"><?= $editar ? 'Guardar cambios' : 'Agregar' ?></button>
            <?php if ($editar): ?>
                <a class="btn btn-outline-secondary" href="catalogo.php?tipo=<?= $tipo ?>">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</div></div>

<div class="card"><div class="card-body">
    <h4>Listado de <?= e($cat['titulo']) ?></h4>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <?php foreach ($cat['campos'] as $nombre): ?>
                        <th><?= e($nombre) ?></th>
                    <?php endforeach; ?>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $registros->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($fila[$id]) ?></td>
                        <?php foreach ($cat['campos'] as $campo => $nombre): ?>
                            <td><?= e($fila[$campo]) ?></td>
                        <?php endforeach; ?>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-primary" href="catalogo.php?tipo=<?= $tipo ?>&editar=<?= e($fila[$id]) ?>">Editar</a>
                            <form method="post" action="catalogo.php?tipo=<?= $tipo ?>" class="d-inline"
                                  onsubmit="return confirm('¿Seguro que quieres eliminar este registro?')">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= e($fila[$id]) ?>">
                                <button class="btn btn-sm btn-danger">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div></div>
<?php pie(); ?>
