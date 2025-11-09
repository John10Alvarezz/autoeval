<?php
require_once '../config/config.php';
validarTipoUsuario(['docente', 'admin']);

$titulo = 'Reportes';
include '../includes/header.php';

$pdo = getDBConnection();
$docente_id = $_SESSION['usuario_id'];

// Obtener asignaturas del docente
$stmt = $pdo->prepare("
    SELECT a.*, c.nombre as carrera_nombre 
    FROM asignaturas a
    JOIN carreras c ON a.carrera_id = c.id
    WHERE a.docente_id = ? AND a.activa = 1
    ORDER BY c.nombre, a.nombre
");
$stmt->execute([$docente_id]);
$asignaturas = $stmt->fetchAll();

// Obtener estadísticas
$asignatura_id = $_GET['asignatura_id'] ?? null;
$estadisticas = null;

if ($asignatura_id) {
    // Estadísticas generales
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_autoevaluaciones,
            SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
            SUM(CASE WHEN estado = 'en_proceso' THEN 1 ELSE 0 END) as en_proceso,
            SUM(CASE WHEN estado = 'pausada' THEN 1 ELSE 0 END) as pausadas,
            SUM(CASE WHEN estado = 'incompleta' THEN 1 ELSE 0 END) as incompletas,
            AVG(nota_final) as promedio_notas,
            MIN(nota_final) as nota_minima,
            MAX(nota_final) as nota_maxima
        FROM autoevaluaciones
        WHERE asignatura_id = ?
    ");
    $stmt->execute([$asignatura_id]);
    $estadisticas = $stmt->fetch();
    
    // Obtener autoevaluaciones para el reporte
    $stmt = $pdo->prepare("
        SELECT a.*, u.nombre as estudiante_nombre, u.apellido as estudiante_apellido, 
               u.email as estudiante_email, r.nombre as rubrica_nombre
        FROM autoevaluaciones a
        JOIN usuarios u ON a.estudiante_id = u.id
        JOIN rubricas r ON a.rubrica_id = r.id
        WHERE a.asignatura_id = ?
        ORDER BY u.apellido, u.nombre
    ");
    $stmt->execute([$asignatura_id]);
    $autoevaluaciones = $stmt->fetchAll();
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>Reportes y Estadísticas</h2>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Seleccionar Asignatura</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="">
                    <div class="mb-3">
                        <label for="asignatura_id" class="form-label">Asignatura</label>
                        <select class="form-select" id="asignatura_id" name="asignatura_id" 
                                onchange="this.form.submit()">
                            <option value="">-- Seleccione una asignatura --</option>
                            <?php foreach ($asignaturas as $asig): ?>
                                <option value="<?php echo $asig['id']; ?>" 
                                        <?php echo ($asignatura_id == $asig['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($asig['carrera_nombre'] . ' - ' . $asig['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php if ($asignatura_id && $estadisticas): ?>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Estadísticas Generales</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-3">
                        <strong>Total:</strong> <?php echo $estadisticas['total_autoevaluaciones']; ?>
                    </div>
                    <div class="col-6 mb-3">
                        <strong>Completadas:</strong> 
                        <span class="badge bg-success"><?php echo $estadisticas['completadas']; ?></span>
                    </div>
                    <div class="col-6 mb-3">
                        <strong>En Proceso:</strong> 
                        <span class="badge bg-info"><?php echo $estadisticas['en_proceso']; ?></span>
                    </div>
                    <div class="col-6 mb-3">
                        <strong>Pausadas:</strong> 
                        <span class="badge bg-warning"><?php echo $estadisticas['pausadas']; ?></span>
                    </div>
                    <div class="col-6 mb-3">
                        <strong>Promedio:</strong> 
                        <span class="badge bg-primary">
                            <?php echo $estadisticas['promedio_notas'] ? number_format($estadisticas['promedio_notas'], 2) : 'N/A'; ?>
                        </span>
                    </div>
                    <div class="col-6 mb-3">
                        <strong>Rango:</strong> 
                        <?php if ($estadisticas['nota_minima'] && $estadisticas['nota_maxima']): ?>
                            <?php echo number_format($estadisticas['nota_minima'], 1); ?> - 
                            <?php echo number_format($estadisticas['nota_maxima'], 1); ?>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if ($asignatura_id && $estadisticas): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Exportar Reportes</h5>
            </div>
            <div class="card-body">
                <a href="<?php echo BASE_URL; ?>admin/reportes_exportar_csv.php?asignatura_id=<?php echo $asignatura_id; ?>" 
                   class="btn btn-primary me-2">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Exportar CSV
                </a>
                <a href="<?php echo BASE_URL; ?>admin/reportes_exportar_pdf.php?asignatura_id=<?php echo $asignatura_id; ?>" 
                   class="btn btn-danger">
                    <i class="bi bi-file-earmark-pdf"></i> Exportar PDF
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Detalle de Autoevaluaciones</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Email</th>
                                <th>Rúbrica</th>
                                <th>Estado</th>
                                <th>Nota Autoevaluada</th>
                                <th>Nota Ajustada</th>
                                <th>Nota Final</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($autoevaluaciones as $autoeval): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($autoeval['estudiante_nombre'] . ' ' . $autoeval['estudiante_apellido']); ?></td>
                                    <td><?php echo htmlspecialchars($autoeval['estudiante_email']); ?></td>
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
                                            <?php echo number_format($autoeval['nota_autoevaluada'], 1); ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($autoeval['nota_ajustada']): ?>
                                            <?php echo number_format($autoeval['nota_ajustada'], 1); ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($autoeval['nota_final']): ?>
                                            <strong><?php echo number_format($autoeval['nota_final'], 1); ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted">Pendiente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($autoeval['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>

