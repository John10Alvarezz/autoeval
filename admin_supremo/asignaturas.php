<?php
require_once '../config/config.php';
validarTipoUsuario(['admin_supremo']);

$titulo = 'Gestión de Asignaturas';
include '../includes/header.php';

$pdo = getDBConnection();

$error = '';
$mensaje = '';

// Crear nueva asignatura
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'crear') {
    $carrera_id = $_POST['carrera_id'] ?? null;
    $docente_id = $_POST['docente_id'] ?? null;
    $nombre = sanitizar($_POST['nombre'] ?? '');
    $codigo = sanitizar($_POST['codigo'] ?? '');
    $semestre = sanitizar($_POST['semestre'] ?? '');
    $anio = $_POST['anio'] ?? date('Y');
    
    if (empty($carrera_id) || empty($docente_id) || empty($nombre) || empty($codigo)) {
        $error = 'Por favor, complete todos los campos requeridos';
    } else {
        // Verificar que el docente esté conectado a la carrera
        $stmt = $pdo->prepare("SELECT carrera_id FROM usuarios WHERE id = ? AND tipo = 'docente'");
        $stmt->execute([$docente_id]);
        $docente = $stmt->fetch();
        
        if (!$docente) {
            $error = 'El docente seleccionado no existe o no es válido';
        } elseif (empty($docente['carrera_id'])) {
            $error = 'El docente seleccionado no tiene una carrera asignada. Por favor, asigne una carrera al docente primero.';
        } elseif ($docente['carrera_id'] != $carrera_id) {
            $error = 'El docente seleccionado no está asociado a la carrera seleccionada';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO asignaturas (carrera_id, nombre, codigo, docente_id, semestre, anio) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$carrera_id, $nombre, $codigo, $docente_id, $semestre, $anio]);
                $mensaje = 'Asignatura creada exitosamente';
            } catch (PDOException $e) {
                error_log("Error al crear asignatura: " . $e->getMessage());
                $error = 'Error al crear la asignatura. Puede que el código ya exista para este docente.';
            }
        }
    }
}

// Actualizar asignatura
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar') {
    $id = $_POST['id'] ?? null;
    $carrera_id = $_POST['carrera_id'] ?? null;
    $docente_id = $_POST['docente_id'] ?? null;
    $nombre = sanitizar($_POST['nombre'] ?? '');
    $codigo = sanitizar($_POST['codigo'] ?? '');
    $semestre = sanitizar($_POST['semestre'] ?? '');
    $anio = $_POST['anio'] ?? date('Y');
    $activa = isset($_POST['activa']) ? 1 : 0;
    
    if (empty($id) || empty($carrera_id) || empty($docente_id) || empty($nombre) || empty($codigo)) {
        $error = 'Por favor, complete todos los campos requeridos';
    } else {
        // Verificar que el docente esté conectado a la carrera
        $stmt = $pdo->prepare("SELECT carrera_id FROM usuarios WHERE id = ? AND tipo = 'docente'");
        $stmt->execute([$docente_id]);
        $docente = $stmt->fetch();
        
        if (!$docente) {
            $error = 'El docente seleccionado no existe o no es válido';
        } elseif (empty($docente['carrera_id'])) {
            $error = 'El docente seleccionado no tiene una carrera asignada. Por favor, asigne una carrera al docente primero.';
        } elseif ($docente['carrera_id'] != $carrera_id) {
            $error = 'El docente seleccionado no está asociado a la carrera seleccionada';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE asignaturas 
                    SET carrera_id = ?, nombre = ?, codigo = ?, docente_id = ?, semestre = ?, anio = ?, activa = ?
                    WHERE id = ?
                ");
                $stmt->execute([$carrera_id, $nombre, $codigo, $docente_id, $semestre, $anio, $activa, $id]);
                $mensaje = 'Asignatura actualizada exitosamente';
            } catch (PDOException $e) {
                error_log("Error al actualizar asignatura: " . $e->getMessage());
                $error = 'Error al actualizar la asignatura. Puede que el código ya exista para este docente.';
            }
        }
    }
}

// Eliminar asignatura
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar') {
    $id = $_POST['id'] ?? null;
    
    if ($id) {
        try {
            // Verificar si hay rúbricas o autoevaluaciones asociadas
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rubricas WHERE asignatura_id = ?");
            $stmt->execute([$id]);
            $rubricas = $stmt->fetch();
            
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM autoevaluaciones WHERE asignatura_id = ?");
            $stmt->execute([$id]);
            $autoeval = $stmt->fetch();
            
            if ($rubricas['total'] > 0 || $autoeval['total'] > 0) {
                $error = 'No se puede eliminar la asignatura porque tiene rúbricas o autoevaluaciones asociadas';
            } else {
                $stmt = $pdo->prepare("DELETE FROM asignaturas WHERE id = ?");
                $stmt->execute([$id]);
                $mensaje = 'Asignatura eliminada exitosamente';
            }
        } catch (PDOException $e) {
            error_log("Error al eliminar asignatura: " . $e->getMessage());
            $error = 'Error al eliminar la asignatura';
        }
    }
}

// Obtener asignatura para editar
$asignatura_editar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM asignaturas WHERE id = ?");
    $stmt->execute([$id]);
    $asignatura_editar = $stmt->fetch();
}

// Obtener carreras
$stmt = $pdo->query("SELECT * FROM carreras WHERE activa = 1 ORDER BY nombre");
$carreras = $stmt->fetchAll();

// Obtener docentes
$stmt = $pdo->query("SELECT * FROM usuarios WHERE tipo = 'docente' AND activo = 1 ORDER BY apellido, nombre");
$docentes = $stmt->fetchAll();

// Obtener todas las asignaturas con información relacionada
$stmt = $pdo->query("
    SELECT a.*, c.nombre as carrera_nombre, c.codigo as carrera_codigo,
           u.nombre as docente_nombre, u.apellido as docente_apellido, u.email as docente_email
    FROM asignaturas a
    JOIN carreras c ON a.carrera_id = c.id
    JOIN usuarios u ON a.docente_id = u.id
    ORDER BY c.nombre, a.nombre
");
$asignaturas = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>Gestión de Asignaturas</h2>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>
<?php if ($mensaje): ?>
    <div class="alert alert-success"><?php echo $mensaje; ?></div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo $asignatura_editar ? 'Editar Asignatura' : 'Nueva Asignatura'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" id="formAsignatura">
                    <input type="hidden" name="accion" value="<?php echo $asignatura_editar ? 'actualizar' : 'crear'; ?>">
                    <?php if ($asignatura_editar): ?>
                        <input type="hidden" name="id" value="<?php echo $asignatura_editar['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="carrera_id" class="form-label">Carrera <span class="text-danger">*</span></label>
                        <select class="form-select" id="carrera_id" name="carrera_id" required>
                            <option value="">-- Seleccione una carrera --</option>
                            <?php foreach ($carreras as $carrera): ?>
                                <option value="<?php echo $carrera['id']; ?>"
                                        <?php echo ($asignatura_editar && $asignatura_editar['carrera_id'] == $carrera['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($carrera['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="docente_id" class="form-label">Docente <span class="text-danger">*</span></label>
                        <select class="form-select" id="docente_id" name="docente_id" required>
                            <option value="">-- Seleccione un docente --</option>
                            <?php foreach ($docentes as $docente): ?>
                                <option value="<?php echo $docente['id']; ?>"
                                        data-carrera-id="<?php echo $docente['carrera_id']; ?>"
                                        <?php echo ($asignatura_editar && $asignatura_editar['docente_id'] == $docente['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($docente['apellido'] . ', ' . $docente['nombre'] . ' (' . $docente['email'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">El docente debe estar asociado a la carrera seleccionada</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="codigo" class="form-label">Código <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="codigo" name="codigo" 
                               value="<?php echo htmlspecialchars($asignatura_editar['codigo'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nombre" name="nombre" 
                               value="<?php echo htmlspecialchars($asignatura_editar['nombre'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="semestre" class="form-label">Semestre</label>
                            <input type="text" class="form-control" id="semestre" name="semestre" 
                                   value="<?php echo htmlspecialchars($asignatura_editar['semestre'] ?? ''); ?>"
                                   placeholder="Ej: 2024-1">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="anio" class="form-label">Año</label>
                            <input type="number" class="form-control" id="anio" name="anio" 
                                   value="<?php echo $asignatura_editar['anio'] ?? date('Y'); ?>" 
                                   min="2020" max="2030">
                        </div>
                    </div>
                    
                    <?php if ($asignatura_editar): ?>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="activa" name="activa" 
                                       <?php echo $asignatura_editar['activa'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="activa">
                                    Asignatura Activa
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-<?php echo $asignatura_editar ? 'check' : 'plus'; ?>-circle"></i> 
                        <?php echo $asignatura_editar ? 'Actualizar' : 'Crear'; ?> Asignatura
                    </button>
                    <?php if ($asignatura_editar): ?>
                        <a href="<?php echo BASE_URL; ?>admin_supremo/asignaturas.php" class="btn btn-secondary">
                            Cancelar
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Lista de Asignaturas</h5>
            </div>
            <div class="card-body">
                <?php if (empty($asignaturas)): ?>
                    <p class="text-muted">No hay asignaturas registradas.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Nombre</th>
                                    <th>Carrera</th>
                                    <th>Docente</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($asignaturas as $asig): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($asig['codigo']); ?></td>
                                        <td><?php echo htmlspecialchars($asig['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($asig['carrera_nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($asig['docente_apellido'] . ', ' . $asig['docente_nombre']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $asig['activa'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $asig['activa'] ? 'Activa' : 'Inactiva'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="<?php echo BASE_URL; ?>admin_supremo/asignaturas.php?editar=<?php echo $asig['id']; ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="POST" action="" style="display: inline;" 
                                                  onsubmit="return confirm('¿Está seguro de eliminar esta asignatura?');">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $asig['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Validar que el docente seleccionado pertenezca a la carrera seleccionada
document.getElementById('carrera_id')?.addEventListener('change', function() {
    const carreraId = this.value;
    const docenteSelect = document.getElementById('docente_id');
    
    if (docenteSelect) {
        Array.from(docenteSelect.options).forEach(option => {
            if (option.value && option.dataset.carreraId) {
                if (carreraId && option.dataset.carreraId != carreraId) {
                    option.style.display = 'none';
                } else {
                    option.style.display = 'block';
                }
            }
        });
        
        // Si el docente seleccionado no pertenece a la carrera, limpiar selección
        const selectedOption = docenteSelect.options[docenteSelect.selectedIndex];
        if (selectedOption && selectedOption.dataset.carreraId && selectedOption.dataset.carreraId != carreraId) {
            docenteSelect.value = '';
        }
    }
});

// Validar al enviar el formulario
document.getElementById('formAsignatura')?.addEventListener('submit', function(e) {
    const carreraId = document.getElementById('carrera_id').value;
    const docenteId = document.getElementById('docente_id').value;
    const selectedOption = document.getElementById('docente_id').options[document.getElementById('docente_id').selectedIndex];
    
    if (carreraId && docenteId && selectedOption && selectedOption.dataset.carreraId) {
        if (selectedOption.dataset.carreraId != carreraId) {
            e.preventDefault();
            alert('El docente seleccionado no está asociado a la carrera seleccionada');
            return false;
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>

