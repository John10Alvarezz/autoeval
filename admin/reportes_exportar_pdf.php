<?php
require_once '../config/config.php';
validarTipoUsuario(['docente', 'admin']);

// Nota: Requiere instalar TCPDF o FPDF
// Para este ejemplo, usaremos una implementación básica con HTML a PDF
// En producción, usar una librería como TCPDF o mPDF

$pdo = getDBConnection();
$docente_id = $_SESSION['usuario_id'];
$asignatura_id = $_GET['asignatura_id'] ?? null;

if (!$asignatura_id) {
    header('Location: ' . BASE_URL . 'admin/reportes.php');
    exit();
}

// Verificar que la asignatura pertenece al docente
$stmt = $pdo->prepare("
    SELECT a.*, c.nombre as carrera_nombre 
    FROM asignaturas a
    JOIN carreras c ON a.carrera_id = c.id
    WHERE a.id = ? AND a.docente_id = ?
");
$stmt->execute([$asignatura_id, $docente_id]);
$asignatura = $stmt->fetch();

if (!$asignatura) {
    header('Location: ' . BASE_URL . 'admin/reportes.php');
    exit();
}

// Obtener datos
$stmt = $pdo->prepare("
    SELECT a.*, u.nombre as estudiante_nombre, u.apellido as estudiante_apellido, 
           u.email as estudiante_email, u.rut, r.nombre as rubrica_nombre
    FROM autoevaluaciones a
    JOIN usuarios u ON a.estudiante_id = u.id
    JOIN rubricas r ON a.rubrica_id = r.id
    WHERE a.asignatura_id = ?
    ORDER BY u.apellido, u.nombre
");
$stmt->execute([$asignatura_id]);
$autoevaluaciones = $stmt->fetchAll();

// Estadísticas
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        AVG(nota_final) as promedio,
        MIN(nota_final) as minima,
        MAX(nota_final) as maxima
    FROM autoevaluaciones
    WHERE asignatura_id = ? AND nota_final IS NOT NULL
");
$stmt->execute([$asignatura_id]);
$estadisticas = $stmt->fetch();

// Generar HTML para PDF
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reporte de Autoevaluaciones</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        h1 { color: #003366; }
        h2 { color: #0066CC; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #003366; color: white; }
        .header { text-align: center; margin-bottom: 30px; }
        .stats { margin: 20px 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>TEC-UCT Autoevaluación</h1>
        <h2>Reporte de Autoevaluaciones</h2>
        <p><strong>Asignatura:</strong> <?php echo htmlspecialchars($asignatura['carrera_nombre'] . ' - ' . $asignatura['nombre']); ?></p>
        <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i'); ?></p>
    </div>
    
    <?php if ($estadisticas): ?>
    <div class="stats">
        <h3>Estadísticas Generales</h3>
        <p><strong>Total de Autoevaluaciones:</strong> <?php echo $estadisticas['total']; ?></p>
        <p><strong>Promedio:</strong> <?php echo $estadisticas['promedio'] ? number_format($estadisticas['promedio'], 2) : 'N/A'; ?></p>
        <p><strong>Nota Mínima:</strong> <?php echo $estadisticas['minima'] ? number_format($estadisticas['minima'], 1) : 'N/A'; ?></p>
        <p><strong>Nota Máxima:</strong> <?php echo $estadisticas['maxima'] ? number_format($estadisticas['maxima'], 1) : 'N/A'; ?></p>
    </div>
    <?php endif; ?>
    
    <table>
        <thead>
            <tr>
                <th>RUT</th>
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
                    <td><?php echo htmlspecialchars($autoeval['rut'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($autoeval['estudiante_nombre'] . ' ' . $autoeval['estudiante_apellido']); ?></td>
                    <td><?php echo htmlspecialchars($autoeval['estudiante_email']); ?></td>
                    <td><?php echo htmlspecialchars($autoeval['rubrica_nombre']); ?></td>
                    <td><?php echo ucfirst(str_replace('_', ' ', $autoeval['estado'])); ?></td>
                    <td><?php echo $autoeval['nota_autoevaluada'] ? number_format($autoeval['nota_autoevaluada'], 1) : '-'; ?></td>
                    <td><?php echo $autoeval['nota_ajustada'] ? number_format($autoeval['nota_ajustada'], 1) : '-'; ?></td>
                    <td><strong><?php echo $autoeval['nota_final'] ? number_format($autoeval['nota_final'], 1) : 'Pendiente'; ?></strong></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($autoeval['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
<?php
$html = ob_get_clean();

// Para una implementación completa, usar una librería como TCPDF o mPDF
// Por ahora, ofrecemos descarga como HTML o redirigimos a una vista
header('Content-Type: text/html; charset=utf-8');
echo $html;
// En producción, usar:
// require_once('tcpdf/tcpdf.php');
// $pdf = new TCPDF();
// $pdf->AddPage();
// $pdf->writeHTML($html);
// $pdf->Output('reporte.pdf', 'D');
?>

