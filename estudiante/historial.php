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
            <!-- Vista de tabla para desktop -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="min-width: 150px;">Asignatura</th>
                            <th style="min-width: 150px;">Rúbrica</th>
                            <th style="min-width: 100px;">Estado</th>
                            <th style="min-width: 120px;">Nota Autoevaluada</th>
                            <th style="min-width: 100px;">Nota Final</th>
                            <th style="min-width: 130px;">Fecha</th>
                            <th style="min-width: 150px;">Acciones</th>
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
            
            <!-- Vista de cards para móvil -->
            <div class="d-md-none">
                <?php foreach ($autoevaluaciones as $autoeval): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6 class="card-title text-primary mb-2">
                                <i class="bi bi-book"></i> <?php echo htmlspecialchars($autoeval['asignatura_nombre']); ?>
                            </h6>
                            <p class="card-text mb-2">
                                <small class="text-muted">
                                    <i class="bi bi-clipboard-check"></i> <strong>Rúbrica:</strong><br>
                                    <?php echo htmlspecialchars($autoeval['rubrica_nombre']); ?>
                                </small>
                            </p>
                            <div class="row mb-2">
                                <div class="col-6">
                                    <small class="text-muted d-block">Estado:</small>
                                    <span class="badge bg-<?php 
                                        echo $autoeval['estado'] === 'completada' ? 'success' : 
                                            ($autoeval['estado'] === 'en_proceso' ? 'info' : 
                                            ($autoeval['estado'] === 'pausada' ? 'warning' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $autoeval['estado'])); ?>
                                    </span>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Fecha:</small>
                                    <small><?php echo date('d/m/Y H:i', strtotime($autoeval['created_at'])); ?></small>
                                </div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-6">
                                    <small class="text-muted d-block">Nota Autoevaluada:</small>
                                    <?php if ($autoeval['nota_autoevaluada']): ?>
                                        <span class="badge bg-primary">
                                            <?php echo number_format($autoeval['nota_autoevaluada'], 1); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Nota Final:</small>
                                    <?php if ($autoeval['nota_final']): ?>
                                        <span class="badge bg-success">
                                            <?php echo number_format($autoeval['nota_final'], 1); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">Pendiente</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="mt-3 d-grid gap-2">
                                <a href="<?php echo BASE_URL; ?>estudiante/autoevaluacion_ver.php?id=<?php echo $autoeval['id']; ?>" 
                                   class="btn btn-sm btn-info">
                                    <i class="bi bi-eye"></i> Ver Detalles
                                </a>
                                <?php if ($autoeval['estado'] === 'en_proceso' || $autoeval['estado'] === 'pausada'): ?>
                                    <a href="<?php echo BASE_URL; ?>estudiante/autoevaluacion_proceso.php?id=<?php echo $autoeval['id']; ?>" 
                                       class="btn btn-sm btn-primary">
                                        <i class="bi bi-play-circle"></i> Continuar Autoevaluación
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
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

