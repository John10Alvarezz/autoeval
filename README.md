# Plataforma de Autoevaluación TEC-UCT

Sistema de autoevaluación estudiantil con validación docente para el Instituto Tecnológico TEC-UCT.

## Requisitos del Sistema

- **Servidor Web**: Apache (incluido en XAMPP)
- **PHP**: Versión 7.4 o superior
- **Base de Datos**: MySQL 5.7 o superior (incluido en XAMPP)
- **Extensiones PHP requeridas**:
  - PDO
  - PDO_MySQL
  - mbstring
  - openssl
  - mail (para envío de correos)

## Instalación en Local (XAMPP)

### Paso 1: Instalar XAMPP

1. Descargar XAMPP desde [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Instalar XAMPP en `C:\xampp` (o la ruta de su preferencia)
3. Iniciar los servicios Apache y MySQL desde el Panel de Control de XAMPP

### Paso 2: Clonar/Descargar el Proyecto

1. Copiar la carpeta del proyecto `autoeval` a la carpeta `htdocs` de XAMPP:
   ```
   C:\xampp\htdocs\autoeval
   ```

### Paso 3: Configurar la Base de Datos

1. Abrir phpMyAdmin: `http://localhost/phpmyadmin`
2. Crear una nueva base de datos llamada `autoeval_tecuct` (o importar el archivo `database/schema.sql`)
3. Importar el archivo SQL:
   - En phpMyAdmin, seleccionar la base de datos `autoeval_tecuct`
   - Ir a la pestaña "Importar"
   - Seleccionar el archivo `database/schema.sql`
   - Hacer clic en "Continuar"

### Paso 4: Configurar la Conexión a la Base de Datos

Editar el archivo `config/database.php` y verificar que las credenciales sean correctas:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Dejar vacío si no hay contraseña en XAMPP
define('DB_NAME', 'autoeval_tecuct');
```

### Paso 5: Configurar el Envío de Correos

1. Editar el archivo `config/config.php` y actualizar las constantes de correo:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'tu_correo@gmail.com');
define('SMTP_PASS', 'tu_contraseña_de_aplicacion');
```

**Nota**: Para Gmail, necesitará generar una "Contraseña de aplicación" desde la configuración de seguridad de su cuenta.

2. Instalar PHPMailer usando Composer:
   ```bash
   cd C:\xampp\htdocs\autoeval
   composer require phpmailer/phpmailer
   ```

   Si no tiene Composer instalado:
   - Descargar desde [https://getcomposer.org/](https://getcomposer.org/)
   - O descargar PHPMailer manualmente desde [https://github.com/PHPMailer/PHPMailer](https://github.com/PHPMailer/PHPMailer) y colocarlo en la carpeta `vendor/`

### Paso 6: Configurar la URL Base

Editar el archivo `config/config.php` y actualizar la constante `BASE_URL`:

```php
define('BASE_URL', 'http://localhost/autoeval/');
```

### Paso 7: Crear Carpetas Necesarias

Crear las siguientes carpetas si no existen:
- `assets/img/` (para el logo y favicon)
- `uploads/` (para archivos CSV subidos)

### Paso 8: Colocar el Logo

1. Descargar el logo de TEC-UCT desde [https://tec.uct.cl/](https://tec.uct.cl/)
2. Colocar el logo en `assets/img/logo-uct.png`
3. Colocar el favicon en `assets/img/favicon.png` (opcional)

### Paso 9: Acceder a la Plataforma

1. Abrir el navegador y acceder a: `http://localhost/autoeval/`
2. Iniciar sesión con el usuario administrador por defecto:
   - **Email**: `admin@uct.cl`
   - **Contraseña**: `admin123` (cambiar inmediatamente después del primer acceso)

## Estructura del Proyecto

```
autoeval/
├── admin/              # Módulos de administración
│   ├── rubricas.php
│   ├── estudiantes.php
│   ├── asignaturas.php
│   ├── validaciones.php
│   └── reportes.php
├── estudiante/         # Módulos para estudiantes
│   ├── autoevaluacion.php
│   ├── autoevaluacion_proceso.php
│   ├── historial.php
│   └── autoevaluacion_ver.php
├── assets/            # Recursos estáticos
│   ├── css/
│   ├── js/
│   └── img/
├── config/            # Archivos de configuración
│   ├── config.php
│   ├── database.php
│   └── email.php
├── database/          # Scripts de base de datos
│   └── schema.sql
├── includes/          # Archivos incluidos
│   ├── header.php
│   └── footer.php
├── index.php          # Página principal
├── login.php          # Inicio de sesión
├── logout.php         # Cerrar sesión
└── README.md          # Este archivo
```

## Funcionalidades Principales

### Para Estudiantes
- Autoevaluación con contador de 5 minutos
- Historial de autoevaluaciones
- Visualización de notas
- Pausar/reanudar autoevaluación

### Para Docentes/Administradores
- Gestión de rúbricas (CRUD)
- Carga masiva de estudiantes (CSV/Excel)
- Gestión de asignaturas y carreras
- Validación y ajuste de notas
- Pausar/reiniciar tiempo de autoevaluación
- Generación de reportes (CSV, PDF)
- Exportar/importar rúbricas

## Seguridad

- Validación de correos institucionales (@alu.uct.cl para estudiantes, @uct.cl para docentes)
- Manejo de sesiones seguras
- Sanitización de entradas
- Protección contra SQL Injection (usando PDO con prepared statements)
- Tokens de recuperación de contraseña con expiración

## Correos Institucionales

- **Estudiantes**: Deben usar correos con dominio `@alu.uct.cl`
- **Docentes/Administradores**: Deben usar correos con dominio `@uct.cl`

## Solución de Problemas

### Error de conexión a la base de datos
- Verificar que MySQL esté corriendo en XAMPP
- Verificar las credenciales en `config/database.php`
- Verificar que la base de datos `autoeval_tecuct` exista

### Error al enviar correos
- Verificar la configuración SMTP en `config/config.php`
- Para Gmail, usar "Contraseña de aplicación" en lugar de la contraseña normal
- Verificar que la extensión `openssl` esté habilitada en PHP

### Error 404 en las páginas
- Verificar que el archivo `.htaccess` esté configurado correctamente
- Verificar que `mod_rewrite` esté habilitado en Apache
- Verificar la constante `BASE_URL` en `config/config.php`

### Problemas con el contador de tiempo
- Verificar que JavaScript esté habilitado en el navegador
- Verificar la consola del navegador para errores

## Soporte

Para más información o soporte, contactar al equipo de desarrollo.

## Licencia

Este proyecto es propiedad del Instituto Tecnológico TEC-UCT.

---

**Desarrollado para TEC-UCT - Universidad Católica de Temuco**

