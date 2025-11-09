# Solución: Error "Credenciales Incorrectas"

## Problema
Al intentar iniciar sesión con `admin@uct.cl` y la contraseña `admin123`, aparece el error "Credenciales incorrectas".

## Causa
El hash de la contraseña en la base de datos no corresponde a la contraseña "admin123".

## Soluciones

### Solución 1: Ejecutar Script de Configuración (Recomendado)

1. Abrir el navegador y acceder a:
   ```
   http://localhost/autoeval/install/setup_admin.php
   ```

2. El script generará el hash correcto y actualizará el usuario administrador.

3. Luego intentar iniciar sesión nuevamente con:
   - **Email**: `admin@uct.cl`
   - **Contraseña**: `admin123`

### Solución 2: Actualizar Manualmente en phpMyAdmin

1. Abrir phpMyAdmin: `http://localhost/phpmyadmin`

2. Seleccionar la base de datos `autoeval_tecuct`

3. Ir a la tabla `usuarios`

4. Buscar el usuario con email `admin@uct.cl`

5. Editar el campo `password` y reemplazar con este hash:
   ```
   $2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy
   ```

6. Guardar los cambios

### Solución 3: Ejecutar SQL Directo

Ejecutar este comando SQL en phpMyAdmin:

```sql
UPDATE usuarios 
SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 
    primera_vez = 0 
WHERE email = 'admin@uct.cl';
```

### Solución 4: Recrear la Base de Datos

Si ninguna de las anteriores funciona:

1. Eliminar la base de datos `autoeval_tecuct` en phpMyAdmin

2. Importar nuevamente el archivo `database/schema.sql` (ya actualizado con el hash correcto)

3. Intentar iniciar sesión nuevamente

## Verificación

Después de aplicar cualquiera de las soluciones, verificar que:

1. El usuario existe en la tabla `usuarios`
2. El email es exactamente `admin@uct.cl`
3. El campo `activo` es `1` (o `TRUE`)
4. El hash de la contraseña está actualizado

## Credenciales por Defecto

- **Email**: `admin@uct.cl`
- **Contraseña**: `admin123`

**IMPORTANTE**: Cambiar la contraseña después del primer acceso por seguridad.

