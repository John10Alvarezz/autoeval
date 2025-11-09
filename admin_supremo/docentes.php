<?php
require_once '../config/config.php';
validarTipoUsuario(['admin_supremo']);

$titulo = 'Gestión de Docentes';
include '../includes/header.php';

$pdo = getDBConnection();

$error = '';
$mensaje = '';

// Crear nuevo docente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'crear') {
    $email = sanitizar($_POST['email'] ?? '');
    $nombre = sanitizar($_POST['nombre'] ?? '');
    $apellido = sanitizar($_POST['apellido'] ?? '');
    $rut = sanitizar($_POST['rut'] ?? '');
    $carrera_id = $_POST['carrera_id'] ?? null;
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($nombre) || empty($apellido) || empty($carrera_id)) {
        $error = 'Por favor, complete todos los campos requeridos';
    } elseif (!validarCorreoInstitucional($email, 'docente')) {
        $error = 'El correo debe ser del dominio @uct.cl';
    } elseif (empty($password) || strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres';
    } else {
        try {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO usuarios (email, password, nombre, apellido, rut, tipo, carrera_id, primera_vez) 
                VALUES (?, ?, ?, ?, ?, 'docente', ?, 1)
            ");
            $stmt->execute([$email, $password_hash, $nombre, $apellido, $rut, $carrera_id]);
            $mensaje = 'Docente creado exitosamente. Deberá cambiar su contraseña al iniciar sesión por primera vez.';
        } catch (PDOException $e) {
            error_log("Error al crear docente: " . $e->getMessage());
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $error = 'El correo electrónico ya está registrado';
            } else {
                $error = 'Error al crear el docente';
            }
        }
    }
}

// Actualizar docente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar') {
    $id = $_POST['id'] ?? null;
    $nombre = sanitizar($_POST['nombre'] ?? '');
    $apellido = sanitizar($_POST['apellido'] ?? '');
    $rut = sanitizar($_POST['rut'] ?? '');
    $carrera_id = $_POST['carrera_id'] ?? null;
    $activo = isset($_POST['activo']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    
    if (empty($id) || empty($nombre) || empty($apellido) || empty($carrera_id)) {
        $error = 'Por favor, complete todos los campos requeridos';
    } else {
        try {
            if (!empty($password)) {
                if (strlen($password) < 8) {
                    $error = 'La contraseña debe tener al menos 8 caracteres';
                } else {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        UPDATE usuarios 
                        SET nombre = ?, apellido = ?, rut = ?, carrera_id = ?, activo = ?, password = ?, primera_vez = 1
                        WHERE id = ?
                    ");
                    $stmt->execute([$nombre, $apellido, $rut, $carrera_id, $activo, $password_hash, $id]);
                    $mensaje = 'Docente actualizado exitosamente. Deberá cambiar su contraseña al iniciar sesión.';
                }
            } else {
                $stmt = $pdo->prepare("
                    UPDATE usuarios 
                    SET nombre = ?, apellido = ?, rut = ?, carrera_id = ?, activo = ?
                    WHERE id = ?
                ");
                $stmt->execute([$nombre, $apellido, $rut, $carrera_id, $activo, $id]);
                $mensaje = 'Docente actualizado exitosamente';
            }
        } catch (PDOException $e) {
            error_log("Error al actualizar docente: " . $e->getMessage());
            $error = 'Error al actualizar el docente';
        }
    }
}

// Eliminar docente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar') {
    $id = $_POST['id'] ?? null;
    
    if ($id) {
        try {
            // Verificar si hay asignaturas asociadas
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM asignaturas WHERE docente_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result['total'] > 0) {
                $error = 'No se puede eliminar el docente porque tiene asignaturas asociadas';
            } else {
                $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND tipo = 'docente'");
                $stmt->execute([$id]);
                $mensaje = 'Docente eliminado exitosamente';
            }
        } catch (PDOException $e) {
            error_log("Error al eliminar docente: " . $e->getMessage());
            $error = 'Error al eliminar el docente';
        }
    }
}

// Obtener docente para editar
$docente_editar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ? AND tipo = 'docente'");
    $stmt->execute([$id]);
    $docente_editar = $stmt->fetch();
}

// Obtener carreras
$stmt = $pdo->query("SELECT * FROM carreras WHERE activa = 1 ORDER BY nombre");
$carreras = $stmt->fetchAll();

// Obtener todos los docentes con información relacionada
$stmt = $pdo->query("
    SELECT u.*, c.nombre as carrera_nombre, c.codigo as carrera_codigo,
           COUNT(DISTINCT a.id) as total_asignaturas
    FROM usuarios u
    LEFT JOIN carreras c ON u.carrera_id = c.id
    LEFT JOIN asignaturas a ON u.id = a.docente_id
    WHERE u.tipo = 'docente'
    GROUP BY u.id
    ORDER BY u.apellido, u.nombre
");
$docentes = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>Gestión de Docentes</h2>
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
                <h5 class="mb-0"><?php echo $docente_editar ? 'Editar Docente' : 'Nuevo Docente'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="accion" value="<?php echo $docente_editar ? 'actualizar' : 'crear'; ?>">
                    <?php if ($docente_editar): ?>
                        <input type="hidden" name="id" value="<?php echo $docente_editar['id']; ?>">
                    <?php endif; ?>
                    
                    <?php if (!$docente_editar): ?>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($docente_editar['email'] ?? ''); ?>" 
                                   placeholder="usuario@uct.cl" required>
                            <small class="text-muted">Debe ser del dominio @uct.cl</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña Temporal <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   minlength="8" required>
                            <small class="text-muted">Mínimo 8 caracteres. El docente deberá cambiarla al iniciar sesión.</small>
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" 
                                   value="<?php echo htmlspecialchars($docente_editar['email']); ?>" readonly>
                            <small class="text-muted">El email no se puede cambiar</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Nueva Contraseña (opcional)</label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   minlength="8">
                            <small class="text-muted">Dejar vacío para mantener la contraseña actual. Si se cambia, el docente deberá cambiarla al iniciar sesión.</small>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nombre" name="nombre" 
                               value="<?php echo htmlspecialchars($docente_editar['nombre'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="apellido" class="form-label">Apellido <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="apellido" name="apellido" 
                               value="<?php echo htmlspecialchars($docente_editar['apellido'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="rut" class="form-label">RUT</label>
                        <input type="text" class="form-control" id="rut" name="rut" 
                               value="<?php echo htmlspecialchars($docente_editar['rut'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="carrera_id" class="form-label">Carrera <span class="text-danger">*</span></label>
                        <select class="form-select" id="carrera_id" name="carrera_id" required>
                            <option value="">-- Seleccione una carrera --</option>
                            <?php foreach ($carreras as $carrera): ?>
                                <option value="<?php echo $carrera['id']; ?>"
                                        <?php echo ($docente_editar && $docente_editar['carrera_id'] == $carrera['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($carrera['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">El docente debe estar asociado a una carrera</small>
                    </div>
                    
                    <?php if ($docente_editar): ?>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="activo" name="activo" 
                                       <?php echo $docente_editar['activo'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="activo">
                                    Docente Activo
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-<?php echo $docente_editar ? 'check' : 'plus'; ?>-circle"></i> 
                        <?php echo $docente_editar ? 'Actualizar' : 'Crear'; ?> Docente
                    </button>
                    <?php if ($docente_editar): ?>
                        <a href="<?php echo BASE_URL; ?>admin_supremo/docentes.php" class="btn btn-secondary">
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
                <h5 class="mb-0">Lista de Docentes</h5>
            </div>
            <div class="card-body">
                <?php if (empty($docentes)): ?>
                    <p class="text-muted">No hay docentes registrados.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Carrera</th>
                                    <th>Asignaturas</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($docentes as $docente): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($docente['apellido'] . ', ' . $docente['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($docente['email']); ?></td>
                                        <td><?php echo htmlspecialchars($docente['carrera_nombre'] ?? 'Sin carrera'); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $docente['total_asignaturas']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $docente['activo'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $docente['activo'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="<?php echo BASE_URL; ?>admin_supremo/docentes.php?editar=<?php echo $docente['id']; ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="POST" action="" style="display: inline;" 
                                                  onsubmit="return confirm('¿Está seguro de eliminar este docente?');">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $docente['id']; ?>">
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

<?php include '../includes/footer.php'; ?>

