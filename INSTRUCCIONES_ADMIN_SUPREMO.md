# Instrucciones para Crear y Acceder como Admin Supremo

## Opción 1: Usar el Script de Instalación (Recomendado)

1. **Primero, asegúrese de ejecutar la migración de la base de datos:**
   - Abra phpMyAdmin: `http://localhost/phpmyadmin`
   - Seleccione la base de datos `autoeval_tecuct`
   - Ejecute el script de migración: `database/migrate_admin_supremo.sql`
   - O ejecute este comando SQL directamente:
     ```sql
     ALTER TABLE usuarios MODIFY COLUMN tipo ENUM('estudiante', 'docente', 'admin', 'admin_supremo') NOT NULL;
     ```

2. **Ejecutar el script de instalación:**
   - Abra su navegador y acceda a:
     ```
     http://localhost/autoeval/install/setup_admin_supremo.php
     ```
   - El script creará automáticamente el usuario admin_supremo

3. **Iniciar sesión:**
   - Vaya a: `http://localhost/autoeval/login.php`
   - **Email**: `admin_supremo@uct.cl`
   - **Contraseña**: `admin123`

## Opción 2: Crear Manualmente en phpMyAdmin

1. **Ejecutar la migración de la base de datos:**
   - Abra phpMyAdmin: `http://localhost/phpmyadmin`
   - Seleccione la base de datos `autoeval_tecuct`
   - Ejecute este comando SQL:
     ```sql
     ALTER TABLE usuarios MODIFY COLUMN tipo ENUM('estudiante', 'docente', 'admin', 'admin_supremo') NOT NULL;
     ```

2. **Crear el usuario admin_supremo:**
   - En phpMyAdmin, vaya a la tabla `usuarios`
   - Haga clic en "Insertar" o ejecute este comando SQL:
     ```sql
     INSERT INTO usuarios (email, password, nombre, apellido, tipo, primera_vez) 
     VALUES (
         'admin_supremo@uct.cl', 
         '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 
         'Admin', 
         'Supremo', 
         'admin_supremo', 
         0
     );
     ```
   - **Nota**: El hash de la contraseña corresponde a `admin123`

3. **Iniciar sesión:**
   - Vaya a: `http://localhost/autoeval/login.php`
   - **Email**: `admin_supremo@uct.cl`
   - **Contraseña**: `admin123`

## Opción 3: Usar el Módulo de Docentes (Si ya tiene acceso como admin)

Si ya tiene acceso como `admin` o `admin_supremo`, puede crear nuevos usuarios admin_supremo desde:
- `http://localhost/autoeval/admin_supremo/docentes.php`
- Pero primero debe cambiar el tipo manualmente en la base de datos o crear un usuario docente y luego actualizarlo.

## Credenciales por Defecto

- **Email**: `admin_supremo@uct.cl`
- **Contraseña**: `admin123`
- **Tipo**: `admin_supremo`

**IMPORTANTE**: 
- Cambiar la contraseña después del primer acceso por seguridad
- El email debe ser del dominio `@uct.cl` (como todos los docentes y administradores)
- El usuario admin_supremo NO tiene acceso a rúbricas ni autoevaluaciones

## Funcionalidades del Admin Supremo

El admin_supremo puede gestionar:
- ✅ **Carreras**: Crear, editar, eliminar carreras
- ✅ **Asignaturas**: Crear, editar, eliminar asignaturas (con validación de docente y carrera)
- ✅ **Docentes**: Crear, editar, eliminar docentes (con validación de carrera)
- ✅ **Estudiantes**: Crear, editar, eliminar estudiantes (opcional)

El admin_supremo NO puede:
- ❌ Ver o gestionar rúbricas
- ❌ Ver o gestionar autoevaluaciones
- ❌ Acceder a validaciones o reportes de autoevaluaciones

## Solución de Problemas

### Error: "Correo no autorizado para este tipo de usuario"
- Verifique que el email sea exactamente `admin_supremo@uct.cl` (con dominio @uct.cl)
- Verifique que el tipo de usuario sea `admin_supremo` en la base de datos

### Error: "Credenciales incorrectas"
- Verifique que el hash de la contraseña sea correcto
- Ejecute el script `install/setup_admin_supremo.php` para regenerar el hash

### Error: "El tipo 'admin_supremo' no existe"
- Ejecute primero la migración: `database/migrate_admin_supremo.sql`
- O ejecute el comando ALTER TABLE mencionado arriba

