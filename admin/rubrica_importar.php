<?php
require_once '../config/config.php';
validarTipoUsuario(['docente', 'admin']);

$titulo = 'Importar Rúbrica desde CSV';
include '../includes/header.php';

$pdo = getDBConnection();
$docente_id = $_SESSION['usuario_id'];
$asignatura_id = $_GET['asignatura_id'] ?? null;

$error = '';
$mensaje = '';

// Validar asignatura
if ($asignatura_id) {
    $stmt = $pdo->prepare("SELECT * FROM asignaturas WHERE id = ? AND docente_id = ?");
    $stmt->execute([$asignatura_id, $docente_id]);
    $asignatura = $stmt->fetch();
    
    if (!$asignatura) {
        header('Location: ' . BASE_URL . 'admin/rubricas.php');
        exit();
    }
}

// Procesar importación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo_csv'])) {
    $archivo = $_FILES['archivo_csv'];
    $asignatura_id = $_POST['asignatura_id'] ?? null;
    
    if ($archivo['error'] === UPLOAD_ERR_OK && $asignatura_id) {
        $tmp_name = $archivo['tmp_name'];
        $handle = fopen($tmp_name, 'r');
        
        if ($handle !== false) {
            try {
                $pdo->beginTransaction();
                
                // Leer primera línea (encabezados)
                $encabezados = fgetcsv($handle, 1000, ',');
                
                // Leer nombre de rúbrica
                $linea_rubrica = fgetcsv($handle, 1000, ',');
                $nombre_rubrica = $linea_rubrica[0] ?? 'Rúbrica Importada';
                $descripcion_rubrica = $linea_rubrica[1] ?? '';
                
                // Crear rúbrica
                $stmt = $pdo->prepare("INSERT INTO rubricas (asignatura_id, nombre, descripcion) VALUES (?, ?, ?)");
                $stmt->execute([$asignatura_id, $nombre_rubrica, $descripcion_rubrica]);
                $rubrica_id = $pdo->lastInsertId();
                
                // Leer criterios
                $criterio_actual = null;
                $orden_criterio = 0;
                
                while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                    if (count($data) >= 4) {
                        $tipo = trim($data[0]);
                        $nombre = trim($data[1]);
                        $descripcion = trim($data[2]);
                        $valor = trim($data[3]);
                        
                        if ($tipo === 'Criterio' && !empty($nombre)) {
                            // Crear criterio
                            $peso = isset($data[4]) ? floatval($data[4]) : 0;
                            $orden_criterio++;
                            
                            $stmt = $pdo->prepare("
                                INSERT INTO criterios (rubrica_id, nombre, descripcion, peso, orden) 
                                VALUES (?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([$rubrica_id, $nombre, $descripcion, $peso, $orden_criterio]);
                            $criterio_id = $pdo->lastInsertId();
                            $criterio_actual = $criterio_id;
                        } elseif ($tipo === 'Nivel' && $criterio_actual && !empty($nombre)) {
                            // Crear nivel
                            $puntaje = floatval($valor);
                            $orden_nivel = isset($data[4]) ? intval($data[4]) : 0;
                            
                            $stmt = $pdo->prepare("
                                INSERT INTO niveles (criterio_id, nombre, descripcion, puntaje, orden) 
                                VALUES (?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([$criterio_actual, $nombre, $descripcion, $puntaje, $orden_nivel]);
                        }
                    }
                }
                
                $pdo->commit();
                fclose($handle);
                $mensaje = 'Rúbrica importada exitosamente';
                header('refresh:2;url=' . BASE_URL . 'admin/rubrica_ver.php?id=' . $rubrica_id);
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Error al importar rúbrica: " . $e->getMessage());
                $error = 'Error al importar la rúbrica. Verifique el formato del archivo.';
            }
        } else {
            $error = 'Error al leer el archivo';
        }
    } else {
        $error = 'Error al subir el archivo o asignatura no seleccionada';
    }
}

// Obtener asignaturas
$stmt = $pdo->prepare("
    SELECT a.*, c.nombre as carrera_nombre 
    FROM asignaturas a
    JOIN carreras c ON a.carrera_id = c.id
    WHERE a.docente_id = ? AND a.activa = 1
    ORDER BY c.nombre, a.nombre
");
$stmt->execute([$docente_id]);
$asignaturas = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>Importar Rúbrica desde CSV</h2>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>
<?php if ($mensaje): ?>
    <div class="alert alert-success"><?php echo $mensaje; ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Subir Archivo CSV</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="asignatura_id" class="form-label">Asignatura <span class="text-danger">*</span></label>
                        <select class="form-select" id="asignatura_id" name="asignatura_id" required>
                            <option value="">-- Seleccione una asignatura --</option>
                            <?php foreach ($asignaturas as $asig): ?>
                                <option value="<?php echo $asig['id']; ?>" 
                                        <?php echo ($asignatura_id == $asig['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($asig['carrera_nombre'] . ' - ' . $asig['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="archivo_csv" class="form-label">Archivo CSV <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="archivo_csv" name="archivo_csv" 
                               accept=".csv" required>
                        <small class="text-muted">
                            Formato esperado:<br>
                            - Primera línea: Nombre de rúbrica, Descripción<br>
                            - Líneas siguientes: Tipo (Criterio/Nivel), Nombre, Descripción, Valor, Peso/Orden
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload"></i> Importar Rúbrica
                    </button>
                    <a href="<?php echo BASE_URL; ?>admin/rubricas.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </a>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Formato del Archivo CSV</h5>
            </div>
            <div class="card-body">
                <p>El archivo CSV debe tener el siguiente formato:</p>
                <pre class="bg-light p-3">
Nombre Rúbrica,Descripción
Criterio,Nombre Criterio 1,Descripción,0,10
Nivel,Nombre Nivel 1,Descripción,7.0,1
Nivel,Nombre Nivel 2,Descripción,5.0,2
Criterio,Nombre Criterio 2,Descripción,0,20
Nivel,Nombre Nivel 1,Descripción,7.0,1
                </pre>
                <p class="small text-muted">
                    <strong>Columnas:</strong><br>
                    1. Tipo (Criterio/Nivel)<br>
                    2. Nombre<br>
                    3. Descripción<br>
                    4. Valor (Puntaje para niveles, 0 para criterios)<br>
                    5. Peso (para criterios) u Orden (para niveles)
                </p>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

