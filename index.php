<?php
require_once 'config/config.php';
validarSesion();

$titulo = 'Inicio';
$usuario_tipo = $_SESSION['usuario_tipo'];

include 'includes/header.php';

$pdo = getDBConnection();

// Obtener estadísticas según tipo de usuario
if ($usuario_tipo === 'estudiante') {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total, 
               SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
               SUM(CASE WHEN estado = 'en_proceso' THEN 1 ELSE 0 END) as en_proceso
        FROM autoevaluaciones 
        WHERE estudiante_id = ?
    ");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats = $stmt->fetch();
    
    // Obtener última autoevaluación
    $stmt = $pdo->prepare("
        SELECT a.*, asig.nombre as asignatura_nombre, r.nombre as rubrica_nombre
        FROM autoevaluaciones a
        JOIN asignaturas asig ON a.asignatura_id = asig.id
        JOIN rubricas r ON a.rubrica_id = r.id
        WHERE a.estudiante_id = ?
        ORDER BY a.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['usuario_id']]);
    $ultima_autoeval = $stmt->fetch();
} elseif (in_array($usuario_tipo, ['docente', 'admin'])) {
    // Estadísticas para docente/admin
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT a.id) as total_autoevaluaciones,
               COUNT(DISTINCT a.estudiante_id) as total_estudiantes,
               COUNT(DISTINCT a.asignatura_id) as total_asignaturas,
               SUM(CASE WHEN a.estado = 'completada' THEN 1 ELSE 0 END) as completadas
        FROM autoevaluaciones a
        JOIN asignaturas asig ON a.asignatura_id = asig.id
        WHERE asig.docente_id = ?
    ");
    $stmt->execute([$_SESSION['usuario_id']]);
    $stats = $stmt->fetch();
}
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></h2>
    </div>
</div>

<?php if ($usuario_tipo === 'estudiante'): ?>
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Autoevaluaciones</h5>
                    <h2 class="text-primary"><?php echo $stats['total'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Completadas</h5>
                    <h2 class="text-success"><?php echo $stats['completadas'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">En Proceso</h5>
                    <h2 class="text-warning"><?php echo $stats['en_proceso'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($ultima_autoeval): ?>
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Última Autoevaluación</h5>
            </div>
            <div class="card-body">
                <p><strong>Asignatura:</strong> <?php echo htmlspecialchars($ultima_autoeval['asignatura_nombre']); ?></p>
                <p><strong>Rúbrica:</strong> <?php echo htmlspecialchars($ultima_autoeval['rubrica_nombre']); ?></p>
                <p><strong>Estado:</strong> 
                    <span class="badge bg-<?php 
                        echo $ultima_autoeval['estado'] === 'completada' ? 'success' : 
                            ($ultima_autoeval['estado'] === 'en_proceso' ? 'warning' : 'secondary'); 
                    ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $ultima_autoeval['estado'])); ?>
                    </span>
                </p>
                <?php if ($ultima_autoeval['nota_final']): ?>
                    <p><strong>Nota Final:</strong> <?php echo number_format($ultima_autoeval['nota_final'], 1); ?></p>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>estudiante/autoevaluacion.php?id=<?php echo $ultima_autoeval['id']; ?>" 
                   class="btn btn-primary">
                    Ver Detalles
                </a>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="row mt-4">
        <div class="col-12">
            <a href="<?php echo BASE_URL; ?>estudiante/autoevaluacion.php" class="btn btn-primary btn-lg w-100">
                <i class="bi bi-clipboard-check"></i> Iniciar Nueva Autoevaluación
            </a>
        </div>
    </div>

<?php elseif (in_array($usuario_tipo, ['docente', 'admin'])): ?>
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Autoevaluaciones</h5>
                    <h2 class="text-primary"><?php echo $stats['total_autoevaluaciones'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Estudiantes</h5>
                    <h2 class="text-info"><?php echo $stats['total_estudiantes'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Asignaturas</h5>
                    <h2 class="text-secondary"><?php echo $stats['total_asignaturas'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Completadas</h5>
                    <h2 class="text-success"><?php echo $stats['completadas'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Accesos Rápidos</h5>
                </div>
                <div class="card-body">
                    <a href="<?php echo BASE_URL; ?>admin/rubricas.php" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-list-check"></i> Gestionar Rúbricas
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/estudiantes.php" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-people"></i> Gestionar Estudiantes
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/validaciones.php" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-check-circle"></i> Validar Autoevaluaciones
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/reportes.php" class="btn btn-primary w-100">
                        <i class="bi bi-file-earmark-bar-graph"></i> Generar Reportes
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Información</h5>
                </div>
                <div class="card-body">
                    <p>Bienvenido al panel de administración de la plataforma de autoevaluación TEC-UCT.</p>
                    <p>Desde aquí puede gestionar rúbricas, estudiantes, asignaturas y validar las autoevaluaciones realizadas por los estudiantes.</p>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($usuario_tipo === 'admin_supremo'): ?>
    <?php
    // Estadísticas para admin_supremo
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM carreras");
    $total_carreras = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM asignaturas");
    $total_asignaturas = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'docente'");
    $total_docentes = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'estudiante'");
    $total_estudiantes = $stmt->fetch()['total'];
    ?>
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Carreras</h5>
                    <h2 class="text-primary"><?php echo $total_carreras; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Asignaturas</h5>
                    <h2 class="text-info"><?php echo $total_asignaturas; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Docentes</h5>
                    <h2 class="text-secondary"><?php echo $total_docentes; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Estudiantes</h5>
                    <h2 class="text-success"><?php echo $total_estudiantes; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Accesos Rápidos</h5>
                </div>
                <div class="card-body">
                    <a href="<?php echo BASE_URL; ?>admin_supremo/carreras.php" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-building"></i> Gestionar Carreras
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin_supremo/asignaturas.php" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-book"></i> Gestionar Asignaturas
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin_supremo/docentes.php" class="btn btn-primary w-100 mb-2">
                        <i class="bi bi-person-badge"></i> Gestionar Docentes
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin_supremo/estudiantes.php" class="btn btn-primary w-100">
                        <i class="bi bi-people"></i> Gestionar Estudiantes
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Información</h5>
                </div>
                <div class="card-body">
                    <p>Bienvenido al panel de administración suprema de la plataforma de autoevaluación TEC-UCT.</p>
                    <p>Desde aquí puede gestionar carreras, asignaturas, docentes y estudiantes. No tiene acceso a rúbricas ni autoevaluaciones.</p>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

