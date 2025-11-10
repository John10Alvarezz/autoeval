<?php
/**
 * Script de diagnóstico para problemas de login
 * Ejecutar desde el navegador: http://localhost/autoeval/diagnostico_login.php
 */

require_once 'config/config.php';

// Solo permitir ejecución desde localhost
if ($_SERVER['SERVER_NAME'] !== 'localhost' && $_SERVER['SERVER_NAME'] !== '127.0.0.1') {
    die('Este script solo puede ejecutarse desde localhost.');
}

echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Diagnóstico de Login - Admin Supremo</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
</head>
<body class='bg-light'>
    <div class='container mt-5'>
        <div class='row justify-content-center'>
            <div class='col-md-8'>
                <div class='card shadow'>
                    <div class='card-header bg-primary text-white'>
                        <h4 class='mb-0'>🔍 Diagnóstico de Login - Admin Supremo</h4>
                    </div>
                    <div class='card-body'>
                        <h5>Información del Sistema</h5>
                        <ul>
                            <li><strong>PHP Version:</strong> " . PHP_VERSION . "</li>
                            <li><strong>Servidor:</strong> " . $_SERVER['SERVER_NAME'] . "</li>
                            <li><strong>Base URL:</strong> " . BASE_URL . "</li>
                        </ul>
                        <hr>";

try {
    $pdo = getDBConnection();
    echo "<h5>✅ Conexión a Base de Datos: OK</h5>";
    
    // Verificar si el usuario existe
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->execute(['admin_supremo@uct.cl']);
    $usuario = $stmt->fetch();
    
    if ($usuario) {
        echo "<h5>✅ Usuario encontrado en la base de datos</h5>";
        echo "<table class='table table-bordered mt-3'>";
        echo "<tr><th>Campo</th><th>Valor</th></tr>";
        echo "<tr><td>ID</td><td>" . htmlspecialchars($usuario['id']) . "</td></tr>";
        echo "<tr><td>Email</td><td>" . htmlspecialchars($usuario['email']) . "</td></tr>";
        echo "<tr><td>Nombre</td><td>" . htmlspecialchars($usuario['nombre']) . "</td></tr>";
        echo "<tr><td>Apellido</td><td>" . htmlspecialchars($usuario['apellido']) . "</td></tr>";
        echo "<tr><td>Tipo</td><td>" . htmlspecialchars($usuario['tipo']) . "</td></tr>";
        echo "<tr><td>Activo</td><td>" . ($usuario['activo'] ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-danger">NO - Este es el problema!</span>') . "</td></tr>";
        echo "<tr><td>Primera Vez</td><td>" . ($usuario['primera_vez'] ? 'Sí' : 'No') . "</td></tr>";
        echo "<tr><td>Hash de Contraseña</td><td><code>" . htmlspecialchars(substr($usuario['password'], 0, 30)) . "...</code></td></tr>";
        echo "</table>";
        
        // Verificar si está activo
        if (!$usuario['activo']) {
            echo "<div class='alert alert-danger mt-3'>";
            echo "<strong>⚠️ PROBLEMA ENCONTRADO:</strong> El usuario está INACTIVO (activo = 0). ";
            echo "Esto impide el login. Necesita activar el usuario.";
            echo "</div>";
        }
        
        // Probar verificación de contraseña
        echo "<hr><h5>Prueba de Verificación de Contraseña</h5>";
        $password_test = 'admin123';
        $verificacion = password_verify($password_test, $usuario['password']);
        
        if ($verificacion) {
            echo "<div class='alert alert-success'>";
            echo "✅ La contraseña 'admin123' es CORRECTA para el hash almacenado.";
            echo "</div>";
        } else {
            echo "<div class='alert alert-danger'>";
            echo "❌ La contraseña 'admin123' NO coincide con el hash almacenado.";
            echo "<br>El hash en la base de datos podría ser incorrecto o la contraseña fue cambiada.";
            echo "</div>";
        }
        
        // Verificar validación de correo
        echo "<hr><h5>Validación de Correo Institucional</h5>";
        $email = 'admin_supremo@uct.cl';
        $tipoEsperado = '';
        if (strpos($email, DOMINIO_ESTUDIANTE) !== false) {
            $tipoEsperado = 'estudiante';
        } elseif (strpos($email, DOMINIO_DOCENTE) !== false) {
            $tipoEsperado = in_array($usuario['tipo'], ['docente', 'admin', 'admin_supremo']) ? $usuario['tipo'] : 'docente';
        }
        
        echo "<ul>";
        echo "<li><strong>Email:</strong> " . htmlspecialchars($email) . "</li>";
        echo "<li><strong>Dominio Estudiante:</strong> " . DOMINIO_ESTUDIANTE . "</li>";
        echo "<li><strong>Dominio Docente:</strong> " . DOMINIO_DOCENTE . "</li>";
        echo "<li><strong>Tipo Esperado:</strong> " . ($tipoEsperado ?: 'No encontrado') . "</li>";
        echo "<li><strong>Tipo del Usuario:</strong> " . htmlspecialchars($usuario['tipo']) . "</li>";
        echo "<li><strong>¿Coinciden?</strong> " . ($tipoEsperado && $usuario['tipo'] === $tipoEsperado ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-danger">No</span>') . "</li>";
        echo "</ul>";
        
    } else {
        echo "<div class='alert alert-warning'>";
        echo "<strong>⚠️ PROBLEMA:</strong> El usuario 'admin_supremo@uct.cl' NO existe en la base de datos.";
        echo "<br>Necesita crear el usuario primero.";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<strong>❌ Error de Base de Datos:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}

echo "
                        <hr>
                        <h5>Acciones Disponibles</h5>
                        <div class='d-grid gap-2'>
                            <a href='install/setup_admin_supremo.php' class='btn btn-primary'>
                                🔧 Ejecutar Script de Configuración
                            </a>
                            <a href='resetear_admin_supremo.php' class='btn btn-warning'>
                                🔄 Resetear Contraseña de Admin Supremo
                            </a>
                            <a href='login.php' class='btn btn-secondary'>
                                ← Volver al Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>";
?>

