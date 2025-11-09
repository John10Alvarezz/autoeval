<?php
require_once '../config/config.php';
validarTipoUsuario(['docente', 'admin']);

$titulo = 'Ver Rúbrica';
include '../includes/header.php';

$pdo = getDBConnection();
$docente_id = $_SESSION['usuario_id'];
$rubrica_id = $_GET['id'] ?? null;

if (!$rubrica_id) {
    header('Location: ' . BASE_URL . 'admin/rubricas.php');
    exit();
}

// Obtener rúbrica
$stmt = $pdo->prepare("
    SELECT r.*, a.nombre as asignatura_nombre, c.nombre as carrera_nombre
    FROM rubricas r
    JOIN asignaturas a ON r.asignatura_id = a.id
    JOIN carreras c ON a.carrera_id = c.id
    WHERE r.id = ? AND a.docente_id = ?
");
$stmt->execute([$rubrica_id, $docente_id]);
$rubrica = $stmt->fetch();

if (!$rubrica) {
    header('Location: ' . BASE_URL . 'admin/rubricas.php');
    exit();
}

// Obtener criterios con niveles
$stmt = $pdo->prepare("
    SELECT c.*, 
           GROUP_CONCAT(n.id ORDER BY n.orden SEPARATOR '||') as nivel_ids,
           GROUP_CONCAT(n.nombre ORDER BY n.orden SEPARATOR '||') as nivel_nombres,
           GROUP_CONCAT(n.descripcion ORDER BY n.orden SEPARATOR '||') as nivel_descripciones,
           GROUP_CONCAT(n.puntaje ORDER BY n.orden SEPARATOR '||') as nivel_puntajes
    FROM criterios c
    LEFT JOIN niveles n ON c.id = n.criterio_id
    WHERE c.rubrica_id = ?
    GROUP BY c.id
    ORDER BY c.orden
");
$stmt->execute([$rubrica_id]);
$criterios = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>Rúbrica: <?php echo htmlspecialchars($rubrica['nombre']); ?></h2>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Información General</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p><strong>Carrera:</strong> <?php echo htmlspecialchars($rubrica['carrera_nombre']); ?></p>
                <p><strong>Asignatura:</strong> <?php echo htmlspecialchars($rubrica['asignatura_nombre']); ?></p>
            </div>
            <div class="col-md-6">
                <p><strong>Estado:</strong> 
                    <span class="badge bg-<?php echo $rubrica['activa'] ? 'success' : 'secondary'; ?>">
                        <?php echo $rubrica['activa'] ? 'Activa' : 'Inactiva'; ?>
                    </span>
                </p>
                <p><strong>Fecha de Creación:</strong> <?php echo date('d/m/Y H:i', strtotime($rubrica['created_at'])); ?></p>
            </div>
        </div>
        <?php if ($rubrica['descripcion']): ?>
            <p><strong>Descripción:</strong> <?php echo nl2br(htmlspecialchars($rubrica['descripcion'])); ?></p>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Criterios de Evaluación (<?php echo count($criterios); ?>)</h5>
    </div>
    <div class="card-body">
        <?php foreach ($criterios as $index => $criterio): ?>
            <div class="card mb-3 criterio-card">
                <div class="card-header">
                    <h6 class="mb-0">
                        Criterio <?php echo ($index + 1); ?>: <?php echo htmlspecialchars($criterio['nombre']); ?>
                        <?php if ($criterio['peso'] > 0): ?>
                            <span class="badge bg-info">Peso: <?php echo number_format($criterio['peso'], 1); ?>%</span>
                        <?php endif; ?>
                    </h6>
                </div>
                <div class="card-body">
                    <?php if ($criterio['descripcion']): ?>
                        <p class="text-muted"><?php echo htmlspecialchars($criterio['descripcion']); ?></p>
                    <?php endif; ?>
                    
                    <?php
                    $nivel_ids = explode('||', $criterio['nivel_ids']);
                    $nivel_nombres = explode('||', $criterio['nivel_nombres']);
                    $nivel_descripciones = explode('||', $criterio['nivel_descripciones']);
                    $nivel_puntajes = explode('||', $criterio['nivel_puntajes']);
                    ?>
                    
                    <h6>Niveles de Evaluación:</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Nivel</th>
                                    <th>Descripción</th>
                                    <th>Puntaje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($i = 0; $i < count($nivel_ids); $i++): ?>
                                    <?php if (!empty($nivel_ids[$i])): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($nivel_nombres[$i]); ?></td>
                                            <td><?php echo htmlspecialchars($nivel_descripciones[$i] ?? '-'); ?></td>
                                            <td><strong><?php echo number_format($nivel_puntajes[$i], 1); ?></strong></td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <a href="<?php echo BASE_URL; ?>admin/rubrica_editar.php?id=<?php echo $rubrica_id; ?>" 
           class="btn btn-primary">
            <i class="bi bi-pencil"></i> Editar Rúbrica
        </a>
        <a href="<?php echo BASE_URL; ?>admin/rubricas.php?asignatura_id=<?php echo $rubrica['asignatura_id']; ?>" 
           class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

