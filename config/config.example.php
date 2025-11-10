<?php
// Archivo de ejemplo de configuración
// Copiar este archivo a config.php y ajustar los valores según su entorno

// Configuración general de la aplicación
session_start();

// Configuración de errores
// En desarrollo: mostrar errores
// En producción: ocultar errores
$entorno = 'desarrollo'; // Cambiar a 'produccion' en producción

if ($entorno === 'desarrollo') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
}

// Zona horaria
date_default_timezone_set('America/Santiago');

// Rutas base
// IMPORTANTE: Cambiar según su entorno
define('BASE_URL', 'http://localhost/autoeval/'); // Cambiar en producción
define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);

// Configuración de correo
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'tu_correo@gmail.com'); // Configurar con correo real
define('SMTP_PASS', 'tu_contraseña'); // Configurar con contraseña real
define('SMTP_FROM_EMAIL', 'noreply@tec.uct.cl');
define('SMTP_FROM_NAME', 'TEC-UCT Autoevaluación');

// Configuración de seguridad
define('SESSION_LIFETIME', 3600); // 1 hora
define('TOKEN_LIFETIME', 3600); // 1 hora para tokens de recuperación
define('AUTOEVAL_TIME_LIMIT', 300); // 5 minutos en segundos

// Dominios permitidos para correos
define('DOMINIO_ESTUDIANTE', '@alu.uct.cl');
define('DOMINIO_DOCENTE', '@uct.cl');

// Incluir conexión a base de datos
require_once BASE_PATH . 'config/database.php';

// Función para validar sesión
function validarSesion() {
    if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_tipo'])) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
    
    // Verificar si la sesión expiró
    if (isset($_SESSION['ultima_actividad']) && 
        (time() - $_SESSION['ultima_actividad'] > SESSION_LIFETIME)) {
        session_destroy();
        header('Location: ' . BASE_URL . 'login.php?expired=1');
        exit();
    }
    
    $_SESSION['ultima_actividad'] = time();
}

// Función para validar tipo de usuario
function validarTipoUsuario($tiposPermitidos) {
    validarSesion();
    if (!in_array($_SESSION['usuario_tipo'], $tiposPermitidos)) {
        header('Location: ' . BASE_URL . 'index.php?error=acceso_denegado');
        exit();
    }
}

// Función para sanitizar entrada
function sanitizar($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Función para generar token seguro
function generarToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Función para validar correo institucional
function validarCorreoInstitucional($email, $tipo) {
    if ($tipo === 'estudiante') {
        return strpos($email, DOMINIO_ESTUDIANTE) !== false;
    } elseif (in_array($tipo, ['docente', 'admin', 'admin_supremo'])) {
        return strpos($email, DOMINIO_DOCENTE) !== false;
    }
    return false;
}

// Función para validar RUT chileno según normas oficiales de Chile
function validarRUT($rut) {
    // Si está vacío, no es válido (obligatorio)
    if (empty($rut)) {
        return false;
    }
    
    // Limpiar el RUT: eliminar puntos y espacios, convertir a mayúsculas
    $rut = strtoupper(trim($rut));
    $rut = str_replace(['.', ' '], '', $rut);
    
    // Validar formato: debe tener 7-8 dígitos, un guion y un dígito verificador (0-9 o K)
    if (!preg_match('/^(\d{7,8})-([0-9K])$/', $rut, $matches)) {
        return false;
    }
    
    $numero = $matches[1];
    $digitoVerificador = $matches[2];
    
    // Validar que el número tenga entre 7 y 8 dígitos
    if (strlen($numero) < 7 || strlen($numero) > 8) {
        return false;
    }
    
    // Calcular el dígito verificador según algoritmo chileno
    $suma = 0;
    $multiplicador = 2;
    
    // Recorrer el número de derecha a izquierda
    for ($i = strlen($numero) - 1; $i >= 0; $i--) {
        $suma += intval($numero[$i]) * $multiplicador;
        $multiplicador++;
        // Reiniciar multiplicador cuando llega a 7
        if ($multiplicador > 7) {
            $multiplicador = 2;
        }
    }
    
    // Calcular el resto de la división por 11
    $resto = $suma % 11;
    
    // Calcular el dígito verificador
    $digitoCalculado = 11 - $resto;
    
    // Ajustar según reglas chilenas
    if ($digitoCalculado == 11) {
        $digitoCalculado = 0;
    } elseif ($digitoCalculado == 10) {
        $digitoCalculado = 'K';
    } else {
        $digitoCalculado = strval($digitoCalculado);
    }
    
    // Comparar el dígito calculado con el ingresado
    return strval($digitoCalculado) === strval($digitoVerificador);
}

// Función para formatear RUT (agregar puntos y guion)
function formatearRUT($rut) {
    if (empty($rut)) {
        return '';
    }
    
    // Limpiar el RUT
    $rut = strtoupper(trim($rut));
    $rut = str_replace(['.', ' ', '-'], '', $rut);
    
    // Separar número y dígito verificador
    if (preg_match('/^(\d{7,8})([\dK])$/', $rut, $matches)) {
        $numero = $matches[1];
        $digito = $matches[2];
        
        // Agregar puntos cada 3 dígitos desde la derecha
        $numeroFormateado = '';
        $longitud = strlen($numero);
        
        for ($i = 0; $i < $longitud; $i++) {
            if ($i > 0 && ($longitud - $i) % 3 == 0) {
                $numeroFormateado .= '.';
            }
            $numeroFormateado .= $numero[$i];
        }
        
        return $numeroFormateado . '-' . $digito;
    }
    
    return $rut;
}
?>

