<?php
require_once '../config/config.php';
validarTipoUsuario(['estudiante']);

$titulo = 'Historial de Autoevaluaciones';
include '../includes/header.php';

$pdo = getDBConnection();
$estudiante_id = $_SESSION['usuario_id'];

// Obtener historial
$stmt = $pdo->prepare("
    SELECT a.*, asig.nombre as asignatura_nombre, r.nombre as rubrica_nombre
    FROM autoevaluaciones a
    JOIN asignaturas asig ON a.asignatura_id = asig.id
    JOIN rubricas r ON a.rubrica_id = r.id
    WHERE a.estudiante_id = ?
    ORDER BY a.created_at DESC
");
$stmt->execute([$estudiante_id]);
$autoevaluaciones = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>Historial de Autoevaluaciones</h2>
    </div>
</div>

<?php if (empty($autoevaluaciones)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No tiene autoevaluaciones registradas aún.
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Mis Autoevaluaciones (<?php echo count($autoevaluaciones); ?>)</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Asignatura</th>
                            <th>Rúbrica</th>
                            <th>Estado</th>
                            <th>Nota Autoevaluada</th>
                            <th>Nota Final</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($autoevaluaciones as $autoeval): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($autoeval['asignatura_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($autoeval['rubrica_nombre']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $autoeval['estado'] === 'completada' ? 'success' : 
                                            ($autoeval['estado'] === 'en_proceso' ? 'info' : 
                                            ($autoeval['estado'] === 'pausada' ? 'warning' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $autoeval['estado'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($autoeval['nota_autoevaluada']): ?>
                                        <span class="badge bg-primary">
                                            <?php echo number_format($autoeval['nota_autoevaluada'], 1); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($autoeval['nota_final']): ?>
                                        <span class="badge bg-success fs-6">
                                            <?php echo number_format($autoeval['nota_final'], 1); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Pendiente</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($autoeval['created_at'])); ?></td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>estudiante/autoevaluacion_ver.php?id=<?php echo $autoeval['id']; ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i> Ver
                                    </a>
                                    <?php if ($autoeval['estado'] === 'en_proceso' || $autoeval['estado'] === 'pausada'): ?>
                                        <a href="<?php echo BASE_URL; ?>estudiante/autoevaluacion_proceso.php?id=<?php echo $autoeval['id']; ?>" 
                                           class="btn btn-sm btn-primary">
                                            <i class="bi bi-play"></i> Continuar
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row mt-4">
    <div class="col-12">
        <a href="<?php echo BASE_URL; ?>estudiante/autoevaluacion.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nueva Autoevaluación
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

