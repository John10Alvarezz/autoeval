<?php
// Incluir funciones de notificaciones si el usuario está autenticado
if (isset($_SESSION['usuario_id'])) {
    require_once BASE_PATH . 'includes/notificaciones.php';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($titulo) ? $titulo . ' - ' : ''; ?>TEC-UCT Autoevaluación</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- CSS Personalizado -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>assets/img/favicon.png">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>index.php">
                <img src="<?php echo BASE_URL; ?>assets/img/logo-uct.png" alt="TEC-UCT" height="40" class="me-2">
                <span class="d-none d-md-inline">TEC-UCT Autoevaluación</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>index.php">
                                <i class="bi bi-house"></i> Inicio
                            </a>
                        </li>
                        <?php if ($_SESSION['usuario_tipo'] === 'estudiante'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo BASE_URL; ?>estudiante/autoevaluacion.php">
                                    <i class="bi bi-clipboard-check"></i> Autoevaluación
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo BASE_URL; ?>estudiante/historial.php">
                                    <i class="bi bi-clock-history"></i> Historial
                                </a>
                            </li>
                        <?php elseif ($_SESSION['usuario_tipo'] === 'docente' || $_SESSION['usuario_tipo'] === 'admin'): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-gear"></i> Administración
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/rubricas.php">Rúbricas</a></li>
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/estudiantes.php">Estudiantes</a></li>
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/asignaturas.php">Asignaturas</a></li>
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/validaciones.php">Validaciones</a></li>
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/reportes.php">Reportes</a></li>
                                </ul>
                            </li>
                        <?php elseif ($_SESSION['usuario_tipo'] === 'admin_supremo'): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminSupremoDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-gear"></i> Administración Suprema
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin_supremo/carreras.php">Carreras</a></li>
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin_supremo/asignaturas.php">Asignaturas</a></li>
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin_supremo/docentes.php">Docentes</a></li>
                                    <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin_supremo/estudiantes.php">Estudiantes</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['usuario_id'])): 
                            $notificaciones_count = contarNotificacionesNoLeidas($_SESSION['usuario_id']);
                            $notificaciones = obtenerNotificacionesNoLeidas($_SESSION['usuario_id']);
                        ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="notificacionesDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-bell"></i>
                                <?php if ($notificaciones_count > 0): ?>
                                    <span class="badge bg-danger rounded-pill"><?php echo $notificaciones_count; ?></span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" style="min-width: 300px; max-height: 400px; overflow-y: auto;">
                                <li class="dropdown-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span>Notificaciones</span>
                                        <?php if ($notificaciones_count > 0): ?>
                                            <button type="button" class="btn btn-sm btn-link p-0" onclick="marcarTodasLeidas()">
                                                Marcar todas como leídas
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </li>
                                <?php if (empty($notificaciones)): ?>
                                    <li><span class="dropdown-item-text text-muted">No hay notificaciones nuevas</span></li>
                                <?php else: ?>
                                    <?php foreach ($notificaciones as $notif): ?>
                                        <li>
                                            <a class="dropdown-item <?php echo !$notif['leida'] ? 'bg-light' : ''; ?>" 
                                               href="<?php echo $notif['enlace'] ? BASE_URL . $notif['enlace'] : '#'; ?>"
                                               onclick="marcarNotificacionLeida(<?php echo $notif['id']; ?>)">
                                                <div class="d-flex">
                                                    <div class="flex-shrink-0">
                                                        <i class="bi bi-<?php 
                                                            echo $notif['tipo'] === 'success' ? 'check-circle text-success' : 
                                                                ($notif['tipo'] === 'warning' ? 'exclamation-triangle text-warning' : 
                                                                ($notif['tipo'] === 'danger' ? 'x-circle text-danger' : 'info-circle text-info')); 
                                                        ?>"></i>
                                                    </div>
                                                    <div class="flex-grow-1 ms-2">
                                                        <div class="fw-bold"><?php echo htmlspecialchars($notif['titulo']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($notif['mensaje']); ?></small>
                                                        <div class="text-muted" style="font-size: 0.75rem;">
                                                            <?php echo date('d/m/Y H:i', strtotime($notif['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>perfil.php">Mi Perfil</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>logout.php">Cerrar Sesión</a></li>
                            </ul>
                        </li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>login.php">Iniciar Sesión</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <main class="container-fluid py-4">
    
    <script>
    function marcarNotificacionLeida(notificacionId) {
        fetch('<?php echo BASE_URL; ?>ajax/marcar_notificacion.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'id=' + notificacionId
        }).then(() => {
            location.reload();
        });
    }
    
    function marcarTodasLeidas() {
        fetch('<?php echo BASE_URL; ?>ajax/marcar_todas_notificaciones.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            }
        }).then(() => {
            location.reload();
        });
    }
    </script>

