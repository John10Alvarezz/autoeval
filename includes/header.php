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

