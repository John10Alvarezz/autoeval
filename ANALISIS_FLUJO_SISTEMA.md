# Análisis del Flujo del Sistema - Plataforma de Autoevaluación TEC-UCT

## 📋 Índice
1. [Admin Supremo](#1-admin-supremo)
2. [Docente](#2-docente)
3. [Estudiante](#3-estudiante)
4. [Conexiones entre Perfiles](#4-conexiones-entre-perfiles)
5. [Problemas Identificados](#5-problemas-identificados)
6. [Recomendaciones](#6-recomendaciones)

---

## 1. Admin Supremo

### 🎯 Funcionalidades y Permisos

#### ✅ **Puede hacer:**
- **Carreras**: CRUD completo (crear, leer, actualizar, eliminar)
  - Crear nuevas carreras con código único
  - Activar/desactivar carreras
  - Eliminar carreras (solo si no tienen asignaturas asociadas)

- **Asignaturas**: CRUD completo
  - Crear asignaturas vinculadas a carrera y docente
  - **Validación**: Verifica que el docente esté asociado a la carrera seleccionada
  - Editar asignaturas existentes
  - Eliminar asignaturas (solo si no tienen rúbricas o autoevaluaciones)

- **Docentes**: CRUD completo
  - Crear docentes con contraseña temporal
  - Asociar docentes a carreras (obligatorio)
  - **Validación**: El docente debe tener una carrera asignada
  - Ver cantidad de asignaturas por docente
  - Eliminar docentes (solo si no tienen asignaturas)

- **Estudiantes**: CRUD completo (opcional)
  - Crear estudiantes individualmente
  - Carga masiva desde CSV
  - Asociar estudiantes a carreras
  - Filtrar por carrera
  - Eliminar estudiantes (solo si no tienen autoevaluaciones)

#### ❌ **NO puede hacer:**
- Ver o gestionar rúbricas
- Ver o gestionar autoevaluaciones
- Acceder a validaciones de autoevaluaciones
- Generar reportes
- Ver notas o resultados

### 🔄 Flujo de Trabajo

```
1. Login (primera vez → cambio de contraseña obligatorio)
   ↓
2. Dashboard con estadísticas globales
   ↓
3. Gestión de Carreras
   - Crear carreras base del sistema
   ↓
4. Gestión de Docentes
   - Crear docentes asociados a carreras
   - Docente debe cambiar contraseña en primer login
   ↓
5. Gestión de Asignaturas
   - Crear asignaturas (validación: docente debe pertenecer a la carrera)
   ↓
6. Gestión de Estudiantes (opcional)
   - Crear estudiantes o carga masiva
   - Asociar a carreras
```

### 🔗 Dependencias
- **Carreras** → Base del sistema (debe existir primero)
- **Docentes** → Dependen de **Carreras** (deben estar asociados)
- **Asignaturas** → Dependen de **Carreras** y **Docentes** (validación cruzada)
- **Estudiantes** → Dependen de **Carreras** (opcional)

---

## 2. Docente

### 🎯 Funcionalidades y Permisos

#### ✅ **Puede hacer:**
- **Asignaturas**: CRUD limitado
  - Crear asignaturas solo para sí mismo (`docente_id = sesión actual`)
  - Ver solo sus propias asignaturas
  - No puede eliminar asignaturas con rúbricas/autoevaluaciones

- **Rúbricas**: CRUD completo
  - Crear rúbricas para sus asignaturas
  - Editar rúbricas (criterios, niveles, pesos)
  - Importar/exportar rúbricas desde CSV
  - Eliminar rúbricas

- **Estudiantes**: Gestión limitada
  - Carga masiva de estudiantes a asignaturas específicas
  - Ver estudiantes de sus asignaturas
  - Exportar listas de estudiantes

- **Autoevaluaciones**: Validación y gestión
  - Ver autoevaluaciones de sus asignaturas
  - Ajustar notas de autoevaluaciones completadas
  - Pausar/reiniciar tiempo de autoevaluaciones en proceso
  - **Reiniciar** autoevaluaciones incompletas (nuevo)
  - Ver detalles completos de autoevaluaciones

- **Reportes**: Generación
  - Generar reportes por asignatura
  - Exportar a CSV y PDF
  - Ver estadísticas de autoevaluaciones

#### ❌ **NO puede hacer:**
- Crear o gestionar carreras
- Crear otros docentes
- Ver autoevaluaciones de otras asignaturas
- Modificar autoevaluaciones completadas (solo ajustar notas)

### 🔄 Flujo de Trabajo

```
1. Login (primera vez → cambio de contraseña obligatorio)
   ↓
2. Dashboard con estadísticas de sus asignaturas
   ↓
3. Crear Asignaturas
   - Seleccionar carrera (debe estar asociado a esa carrera)
   - Crear asignatura con código único
   ↓
4. Crear Rúbricas
   - Seleccionar asignatura
   - Crear criterios y niveles
   - Definir pesos
   ↓
5. Cargar Estudiantes
   - Seleccionar asignatura
   - Carga masiva desde CSV o individual
   ↓
6. Validar Autoevaluaciones
   - Ver autoevaluaciones completadas
   - Ajustar notas si es necesario
   - Reiniciar autoevaluaciones incompletas
   ↓
7. Generar Reportes
   - Seleccionar asignatura
   - Exportar resultados
```

### 🔗 Dependencias
- **Asignaturas** → Depende de que Admin Supremo lo haya asociado a una carrera
- **Rúbricas** → Dependen de **Asignaturas** (debe tener asignaturas creadas)
- **Estudiantes** → Dependen de **Asignaturas** (carga a asignaturas específicas)
- **Autoevaluaciones** → Dependen de **Rúbricas** y **Estudiantes** (creadas por estudiantes)

---

## 3. Estudiante

### 🎯 Funcionalidades y Permisos

#### ✅ **Puede hacer:**
- **Autoevaluaciones**: Realizar y ver
  - Iniciar autoevaluación (una vez por asignatura/rúbrica)
  - Completar autoevaluación en 5 minutos
  - **NO puede volver a realizar** autoevaluaciones completadas
  - Ver autoevaluaciones completadas (solo lectura)
  - Continuar autoevaluaciones en proceso o pausadas
  - Ver historial completo

- **Perfil**: Gestión personal
  - Actualizar datos personales
  - Cambiar contraseña
  - Ver información de cuenta

#### ❌ **NO puede hacer:**
- Ver rúbricas antes de iniciar autoevaluación
- Modificar autoevaluaciones completadas
- Ver notas de otros estudiantes
- Gestionar asignaturas o carreras
- Reiniciar autoevaluaciones incompletas (debe contactar al docente)

### 🔄 Flujo de Trabajo

```
1. Login (primera vez → cambio de contraseña obligatorio)
   ↓
2. Dashboard con estadísticas personales
   ↓
3. Iniciar Autoevaluación
   - Seleccionar asignatura (solo las asignadas)
   - Seleccionar rúbrica disponible
   - Verificar que no esté completada previamente
   ↓
4. Realizar Autoevaluación
   - Responder criterios (seleccionar niveles)
   - Agregar comentarios opcionales
   - Tiempo límite: 5 minutos
   ↓
5. Finalizar
   - Presionar "Finalizar" → Estado: "completada"
   - NO puede volver a realizarla
   ↓
6. Si tiempo se agota
   - Estado: "incompleta" (pendiente)
   - Debe contactar al docente para reiniciar
   ↓
7. Ver Resultados
   - Ver nota autoevaluada
   - Ver nota final (después de ajuste docente)
   - Ver comentarios del docente
```

### 🔗 Dependencias
- **Autoevaluaciones** → Dependen de:
  - Estar asignado a una asignatura (por docente)
  - Que la asignatura tenga una rúbrica activa
  - Que no haya completado esa autoevaluación previamente

---

## 4. Conexiones entre Perfiles

### 🔄 Flujo Completo del Sistema

```
┌─────────────────────────────────────────────────────────────┐
│                    ADMIN SUPREMO                            │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │ Carreras │→ │ Docentes │→ │Asignaturas│→ │Estudiantes│  │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘   │
│       ↓              ↓              ↓              ↓        │
└───────┼──────────────┼──────────────┼──────────────┼────────┘
        │              │              │              │
        │              │              │              │
        ▼              ▼              ▼              ▼
┌─────────────────────────────────────────────────────────────┐
│                      DOCENTE                                │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │Asignaturas│→ │ Rúbricas │→ │Estudiantes│→ │Validaciones│ │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘   │
│       ↓              ↓              ↓              ↓        │
└───────┼──────────────┼──────────────┼──────────────┼────────┘
        │              │              │              │
        │              │              │              │
        ▼              ▼              ▼              ▼
┌─────────────────────────────────────────────────────────────┐
│                    ESTUDIANTE                               │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐   │
│  │Asignaturas│→ │ Rúbricas │→ │Autoeval. │→ │ Resultados│  │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘   │
└─────────────────────────────────────────────────────────────┘
```

### 📊 Matriz de Dependencias

| Entidad | Creada por | Requiere | Usada por |
|---------|-----------|----------|-----------|
| **Carreras** | Admin Supremo | - | Admin Supremo, Docente, Estudiante |
| **Docentes** | Admin Supremo | Carrera | Admin Supremo, Docente |
| **Asignaturas** | Admin Supremo / Docente | Carrera + Docente | Docente, Estudiante |
| **Rúbricas** | Docente | Asignatura | Docente, Estudiante |
| **Estudiantes** | Admin Supremo / Docente | Carrera | Docente, Estudiante |
| **Autoevaluaciones** | Estudiante | Asignatura + Rúbrica + Estudiante | Estudiante, Docente |

### 🔐 Validaciones Cruzadas

1. **Admin Supremo → Asignaturas**
   - ✅ Valida que docente pertenezca a la carrera
   - ✅ Previene crear asignaturas con docentes de otras carreras

2. **Docente → Asignaturas**
   - ✅ Solo puede crear asignaturas para sí mismo
   - ✅ Solo puede seleccionar carreras a las que pertenece

3. **Estudiante → Autoevaluaciones**
   - ✅ Solo puede ver asignaturas a las que está asignado
   - ✅ Solo puede ver rúbricas de sus asignaturas
   - ✅ No puede repetir autoevaluaciones completadas
   - ✅ No puede iniciar si hay una incompleta (pendiente)

4. **Docente → Validaciones**
   - ✅ Solo puede ver autoevaluaciones de sus asignaturas
   - ✅ Puede reiniciar autoevaluaciones incompletas
   - ✅ Puede ajustar notas de autoevaluaciones completadas

---

## 5. Problemas Identificados

### ⚠️ Problemas Críticos

#### 1. **Docente puede crear asignaturas sin validación de carrera** ✅ CORREGIDO
   - **Problema**: En `admin/asignaturas.php`, el docente podía seleccionar cualquier carrera del sistema
   - **Solución**: Agregada validación que verifica que el docente pertenezca a la carrera seleccionada
   - **Ubicación**: `admin/asignaturas.php` líneas 25-33
   - **Estado**: ✅ Corregido - El docente solo puede crear asignaturas para su propia carrera

#### 2. **Falta validación de carrera en carga masiva de estudiantes (docente)** ✅ CORREGIDO
   - **Problema**: El docente podía cargar estudiantes de cualquier carrera a su asignatura
   - **Solución**: Agregada validación que verifica que los estudiantes pertenezcan a la carrera de la asignatura
   - **Ubicación**: `admin/estudiantes.php` líneas 65-70
   - **Estado**: ✅ Corregido - Los estudiantes deben pertenecer a la carrera de la asignatura

#### 3. **Admin Supremo puede crear asignaturas sin verificar que el docente tenga carrera** ✅ CORREGIDO
   - **Problema**: No había validación de que el docente tenga una carrera asignada antes de crear asignaturas
   - **Solución**: Agregada validación que verifica que el docente tenga una carrera asignada antes de crear asignaturas
   - **Ubicación**: `admin_supremo/asignaturas.php` líneas 32-33, 71-72
   - **Estado**: ✅ Corregido - El admin supremo no puede crear asignaturas para docentes sin carrera

### ⚠️ Problemas de Flujo

#### 4. **Estudiante no puede ver qué asignaturas tiene disponibles antes de iniciar** ✅ CORREGIDO
   - **Problema**: No había una vista previa de asignaturas y rúbricas disponibles
   - **Solución**: Agregada vista previa en dashboard del estudiante mostrando asignaturas disponibles con sus rúbricas y estados
   - **Ubicación**: `index.php` líneas 113-216
   - **Estado**: ✅ Corregido - El estudiante puede ver todas sus asignaturas disponibles antes de iniciar

#### 6. **Falta notificación cuando docente reinicia autoevaluación** ✅ CORREGIDO
   - **Problema**: El estudiante no recibía notificación cuando su autoevaluación era reiniciada
   - **Solución**: Implementado sistema completo de notificaciones con tabla en BD y notificaciones en tiempo real
   - **Ubicación**: 
     - `database/schema.sql` líneas 161-173 (tabla notificaciones)
     - `includes/notificaciones.php` (funciones de notificaciones)
     - `includes/header.php` líneas 75-126 (interfaz de notificaciones)
     - `admin/validaciones.php` líneas 103-126 (creación de notificación al reiniciar)
   - **Estado**: ✅ Corregido - El estudiante recibe notificación cuando su autoevaluación es reiniciada

### ⚠️ Problemas de UX

#### 7. **Admin Supremo no puede ver estadísticas de uso** ✅ CORREGIDO
   - **Problema**: No había métricas de cuántas autoevaluaciones se habían realizado
   - **Solución**: Agregado dashboard con estadísticas globales (rúbricas, autoevaluaciones, tasa de completación, alertas)
   - **Ubicación**: `index.php` líneas 312-428
   - **Estado**: ✅ Corregido - El admin supremo puede ver estadísticas globales sin datos sensibles

#### 8. **Falta filtro de búsqueda en listados** ✅ CORREGIDO
   - **Problema**: Listas largas eran difíciles de navegar
   - **Solución**: Agregada búsqueda por nombre, apellido, email y RUT, junto con filtros por carrera
   - **Ubicación**: 
     - `admin_supremo/estudiantes.php` líneas 208-235, 403-436
     - `admin_supremo/docentes.php` líneas 129-166, 290-323
   - **Estado**: ✅ Corregido - Los listados tienen búsqueda y filtros avanzados

---

## 6. Recomendaciones

### 🔧 Mejoras Inmediatas

1. **Validar carrera del docente al crear asignaturas**
   ```php
   // En admin/asignaturas.php
   // Verificar que el docente pertenezca a la carrera seleccionada
   ```

2. **Validar carrera de estudiantes en carga masiva**
   ```php
   // En admin/estudiantes.php
   // Verificar que estudiantes pertenezcan a la carrera de la asignatura
   ```

3. **Agregar vista previa de asignaturas para estudiantes**
   - Mostrar asignaturas disponibles con sus rúbricas
   - Indicar estado de autoevaluaciones (completada, pendiente, disponible)

### 🔧 Mejoras a Mediano Plazo

4. **Sistema de notificaciones**
   - Notificar a estudiantes cuando autoevaluación es reiniciada
   - Notificar a docentes cuando autoevaluación es completada

5. **Dashboard mejorado para Admin Supremo**
   - Estadísticas globales (sin datos sensibles)
   - Gráficos de uso del sistema
   - Alertas de estudiantes sin asignaturas

6. **Búsqueda y filtros avanzados**
   - Búsqueda por nombre, email, RUT
   - Filtros múltiples (carrera + estado + fecha)
   - Paginación en listados largos

### 🔧 Mejoras de Seguridad

7. **Auditoría de acciones**
   - Registrar quién creó/modificó/eliminó cada entidad
   - Log de accesos y acciones importantes

8. **Validación de permisos más estricta**
   - Verificar permisos en cada acción, no solo en carga de página
   - Validar ownership de recursos (docente solo ve sus asignaturas)

### 📊 Flujo Ideal Sugerido

```
ADMIN SUPREMO:
1. Crear Carreras
2. Crear Docentes (asociados a carreras)
3. Crear Asignaturas (validar docente-carrera)
4. Crear Estudiantes (asociados a carreras)

DOCENTE:
1. Ver sus asignaturas (creadas por admin o propias)
2. Crear Rúbricas para sus asignaturas
3. Cargar Estudiantes a sus asignaturas (validar carrera)
4. Validar Autoevaluaciones
5. Generar Reportes

ESTUDIANTE:
1. Ver asignaturas disponibles
2. Ver rúbricas disponibles
3. Iniciar Autoevaluación
4. Completar o quedar pendiente
5. Ver resultados finales
```

---

## ✅ Conclusión

El sistema tiene una **arquitectura sólida** con separación clara de responsabilidades. Las validaciones principales están implementadas, pero hay **oportunidades de mejora** en:

1. **Validaciones cruzadas** más estrictas
2. **Experiencia de usuario** más intuitiva
3. **Comunicación** entre perfiles (notificaciones)
4. **Visibilidad** de información relevante

El flujo general es **lógico y funcional**, pero requiere algunos ajustes para ser más robusto y user-friendly.

