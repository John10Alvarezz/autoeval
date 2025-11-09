<?php
require_once '../config/config.php';
validarTipoUsuario(['estudiante']);

$titulo = 'Resultado de Autoevaluación';
include '../includes/header.php';

$pdo = getDBConnection();
$estudiante_id = $_SESSION['usuario_id'];
$autoeval_id = $_GET['id'] ?? null;

if (!$autoeval_id) {
    header('Location: ' . BASE_URL . 'estudiante/historial.php');
    exit();
}

// Obtener autoevaluación
$stmt = $pdo->prepare("
    SELECT a.*, asig.nombre as asignatura_nombre, r.nombre as rubrica_nombre,
           u.nombre as estudiante_nombre, u.apellido as estudiante_apellido
    FROM autoevaluaciones a
    JOIN asignaturas asig ON a.asignatura_id = asig.id
    JOIN rubricas r ON a.rubrica_id = r.id
    JOIN usuarios u ON a.estudiante_id = u.id
    WHERE a.id = ? AND a.estudiante_id = ?
");
$stmt->execute([$autoeval_id, $estudiante_id]);
$autoeval = $stmt->fetch();

if (!$autoeval) {
    header('Location: ' . BASE_URL . 'estudiante/historial.php');
    exit();
}

// Obtener respuestas
$stmt = $pdo->prepare("
    SELECT ra.*, c.nombre as criterio_nombre, c.peso, n.nombre as nivel_nombre, n.puntaje as nivel_puntaje
    FROM respuestas_autoevaluacion ra
    JOIN criterios c ON ra.criterio_id = c.id
    JOIN niveles n ON ra.nivel_id = n.id
    WHERE ra.autoevaluacion_id = ?
    ORDER BY c.orden
");
$stmt->execute([$autoeval_id]);
$respuestas = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>Resultado de Autoevaluación</h2>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Información General</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p><strong>Asignatura:</strong> <?php echo htmlspecialchars($autoeval['asignatura_nombre']); ?></p>
                <p><strong>Rúbrica:</strong> <?php echo htmlspecialchars($autoeval['rubrica_nombre']); ?></p>
                <p><strong>Estado:</strong> 
                    <span class="badge bg-<?php echo $autoeval['estado'] === 'completada' ? 'success' : 'secondary'; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $autoeval['estado'])); ?>
                    </span>
                </p>
            </div>
            <div class="col-md-6">
                <p><strong>Fecha de Inicio:</strong> <?php echo date('d/m/Y H:i', strtotime($autoeval['tiempo_inicio'])); ?></p>
                <?php if ($autoeval['tiempo_fin']): ?>
                    <p><strong>Fecha de Finalización:</strong> <?php echo date('d/m/Y H:i', strtotime($autoeval['tiempo_fin'])); ?></p>
                <?php endif; ?>
                <p><strong>Nota Autoevaluada:</strong> 
                    <span class="badge bg-primary fs-6">
                        <?php echo $autoeval['nota_autoevaluada'] ? number_format($autoeval['nota_autoevaluada'], 1) : 'N/A'; ?>
                    </span>
                </p>
                <?php if ($autoeval['nota_ajustada']): ?>
                    <p><strong>Nota Ajustada por Docente:</strong> 
                        <span class="badge bg-warning fs-6">
                            <?php echo number_format($autoeval['nota_ajustada'], 1); ?>
                        </span>
                    </p>
                <?php endif; ?>
                <p><strong>Nota Final:</strong> 
                    <span class="badge bg-success fs-5">
                        <?php echo $autoeval['nota_final'] ? number_format($autoeval['nota_final'], 1) : 'Pendiente'; ?>
                    </span>
                </p>
            </div>
        </div>
        
        <?php if ($autoeval['comentario_estudiante']): ?>
            <div class="mt-3">
                <strong>Comentario del Estudiante:</strong>
                <p class="text-muted"><?php echo nl2br(htmlspecialchars($autoeval['comentario_estudiante'])); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($autoeval['comentario_docente']): ?>
            <div class="mt-3">
                <strong>Comentario del Docente:</strong>
                <p class="text-muted"><?php echo nl2br(htmlspecialchars($autoeval['comentario_docente'])); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Detalle de Respuestas</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Criterio</th>
                        <th>Nivel Seleccionado</th>
                        <th>Puntaje</th>
                        <th>Peso</th>
                        <th>Puntaje Ponderado</th>
                        <th>Comentario</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_ponderado = 0;
                    foreach ($respuestas as $resp): 
                        $ponderado = $resp['puntaje'] * ($resp['peso'] / 100);
                        $total_ponderado += $ponderado;
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($resp['criterio_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($resp['nivel_nombre']); ?></td>
                            <td><?php echo number_format($resp['nivel_puntaje'], 1); ?></td>
                            <td><?php echo number_format($resp['peso'], 1); ?>%</td>
                            <td><?php echo number_format($ponderado, 2); ?></td>
                            <td><?php echo $resp['comentario'] ? htmlspecialchars($resp['comentario']) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-primary">
                        <th colspan="4">Total</th>
                        <th><?php echo number_format($total_ponderado, 2); ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <a href="<?php echo BASE_URL; ?>estudiante/historial.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver al Historial
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

