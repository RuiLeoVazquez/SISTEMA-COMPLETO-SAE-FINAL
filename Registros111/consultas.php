<?php
require 'funciones.php';
pedir_sesion();

// Todos los listados y reportes en una sola página: consultas.php?tipo=...
// 'admin'    = solo lo puede ver el administrador
// 'filtrado' = el administrador ve todo, el maestro solo lo suyo y el alumno solo lo suyo
$consultas = [
    'lista_alumnos' => [
        'titulo' => 'Lista de alumnos',
        'admin' => true,
        'filtrado' => false,
        'sql' => "SELECT matricula_al AS Matrícula, CONCAT_WS(' ', nombre_al, apaterno_al, amaterno_al) AS Nombre,
                  mail_al AS Correo, tel_al AS Teléfono, estatus_al AS Estatus
                  FROM alumnos ORDER BY nombre_al",
    ],
    'alumnos_baja' => [
        'titulo' => 'Alumnos dados de baja',
        'admin' => true,
        'filtrado' => false,
        'sql' => "SELECT matricula_al AS Matrícula, CONCAT_WS(' ', nombre_al, apaterno_al, amaterno_al) AS Nombre,
                  mail_al AS Correo, tel_al AS Teléfono
                  FROM alumnos WHERE estatus_al = 'BAJA' ORDER BY nombre_al",
    ],
    'lista_profesores' => [
        'titulo' => 'Lista de profesores',
        'admin' => true,
        'filtrado' => false,
        'sql' => "SELECT nocontrol_prof AS 'No. control', CONCAT_WS(' ', nombre_prof, apaterno_prof, amaterno_prof) AS Nombre,
                  mail_prof AS Correo, tel_prof AS Teléfono, estatus_prof AS Estatus
                  FROM profesores ORDER BY nombre_prof",
    ],
    'lista_materias' => [
        'titulo' => 'Lista de materias',
        'admin' => true,
        'filtrado' => false,
        'sql' => "SELECT m.idmateria AS ID, m.descripcion_mat AS Materia, COUNT(am.idalumn) AS 'Cantidad de alumnos',
                  m.estatus_mat AS Estatus
                  FROM materias m LEFT JOIN asignar_materia am ON am.idmateria = m.idmateria
                  GROUP BY m.idmateria, m.descripcion_mat, m.estatus_mat ORDER BY m.descripcion_mat",
    ],
    'lista_grupos' => [
        'titulo' => 'Lista de grupos',
        'admin' => true,
        'filtrado' => false,
        'sql' => "SELECT g.idgrupo AS ID, g.descripcion_grupo AS Grupo, COUNT(ag.idalumn) AS 'Cantidad de alumnos',
                  g.estatus_grupo AS Estatus
                  FROM grupos g LEFT JOIN asignar_grupo ag ON ag.idgrupo = g.idgrupo
                  GROUP BY g.idgrupo, g.descripcion_grupo, g.estatus_grupo ORDER BY g.descripcion_grupo",
    ],
    'boletas' => [
        'titulo' => 'Boletas generales',
        'admin' => true,
        'filtrado' => false,
        'sql' => "SELECT a.matricula_al AS Matrícula, CONCAT_WS(' ', a.nombre_al, a.apaterno_al, a.amaterno_al) AS Alumno,
                  m.descripcion_mat AS Materia, am.calificacion AS Calificación
                  FROM asignar_materia am
                  JOIN alumnos a ON a.idalumn = am.idalumn
                  JOIN materias m ON m.idmateria = am.idmateria
                  ORDER BY a.nombre_al, m.descripcion_mat",
    ],
    'alumnos_grupo' => [
        'titulo' => 'Alumnos por grupo',
        'admin' => false,
        'filtrado' => true,
        'sql' => "SELECT g.descripcion_grupo AS Grupo, a.matricula_al AS Matrícula,
                  CONCAT_WS(' ', a.nombre_al, a.apaterno_al, a.amaterno_al) AS Alumno
                  FROM asignar_grupo ag
                  JOIN grupos g ON g.idgrupo = ag.idgrupo
                  JOIN alumnos a ON a.idalumn = ag.idalumn
                  WHERE (? = 1 OR ag.idprof = ? OR a.idalumn = ?)
                  ORDER BY g.descripcion_grupo, a.apaterno_al",
    ],
    'materias_alumno' => [
        'titulo' => 'Materias por alumno',
        'admin' => false,
        'filtrado' => true,
        'sql' => "SELECT a.matricula_al AS Matrícula, CONCAT_WS(' ', a.nombre_al, a.apaterno_al) AS Alumno,
                  m.descripcion_mat AS Materia, CONCAT_WS(' ', p.nombre_prof, p.apaterno_prof) AS Profesor
                  FROM asignar_materia am
                  JOIN alumnos a ON a.idalumn = am.idalumn
                  JOIN materias m ON m.idmateria = am.idmateria
                  JOIN profesores p ON p.idprof = am.idprof
                  WHERE (? = 1 OR am.idprof = ? OR a.idalumn = ?)
                  ORDER BY Alumno, Materia",
    ],
    'calificaciones' => [
        'titulo' => 'Calificaciones por materia y grupo',
        'admin' => false,
        'filtrado' => true,
        'sql' => "SELECT m.descripcion_mat AS Materia, COALESCE(g.descripcion_grupo, 'Sin grupo') AS Grupo,
                  a.matricula_al AS Matrícula, CONCAT_WS(' ', a.nombre_al, a.apaterno_al) AS Alumno,
                  am.unidad1 AS U1, am.unidad2 AS U2, am.unidad3 AS U3, am.unidad4 AS U4, am.calificacion AS Promedio
                  FROM asignar_materia am
                  JOIN alumnos a ON a.idalumn = am.idalumn
                  JOIN materias m ON m.idmateria = am.idmateria
                  LEFT JOIN asignar_grupo ag ON ag.idalumn = a.idalumn AND ag.idprof = am.idprof
                  LEFT JOIN grupos g ON g.idgrupo = ag.idgrupo
                  WHERE (? = 1 OR am.idprof = ? OR a.idalumn = ?)
                  ORDER BY Materia, Grupo, Alumno",
    ],
    'boleta' => [
        'titulo' => 'Boleta de calificaciones',
        'admin' => false,
        'filtrado' => true,
        'sql' => "SELECT a.matricula_al AS Matrícula, CONCAT_WS(' ', a.nombre_al, a.apaterno_al, a.amaterno_al) AS Alumno,
                  m.descripcion_mat AS Materia, am.unidad1 AS U1, am.unidad2 AS U2, am.unidad3 AS U3, am.unidad4 AS U4,
                  am.calificacion AS Promedio
                  FROM asignar_materia am
                  JOIN alumnos a ON a.idalumn = am.idalumn
                  JOIN materias m ON m.idmateria = am.idmateria
                  WHERE (? = 1 OR am.idprof = ? OR a.idalumn = ?)
                  ORDER BY Alumno, Materia",
    ],
];

$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
if (!isset($consultas[$tipo])) {
    http_response_code(404);
    exit('Esa consulta no existe.');
}
$consulta = $consultas[$tipo];

if ($consulta['admin'] && !es_admin()) {
    sin_permiso();
}

if ($consulta['filtrado']) {
    $admin = es_admin() ? 1 : 0;
    $profesor = $_SESSION['idprof'];
    $alumno = $_SESSION['idalumn'];

    $q = $conexion->prepare($consulta['sql']);
    $q->bind_param('iii', $admin, $profesor, $alumno);
    $q->execute();
    $resultado = $q->get_result();
} else {
    $resultado = $conexion->query($consulta['sql']);
}

// El alumno regresa a su panel, los demás al menú
$volver = es_alumno() ? 'panel_alumno.php' : 'index.php';

encabezado($consulta['titulo']);
?>
<a href="<?= $volver ?>" class="btn btn-secondary mb-3 d-print-none">Volver</a>
<h2><?= e($consulta['titulo']) ?></h2>
<?php mostrar_tabla($resultado); ?>
<?php pie(); ?>
