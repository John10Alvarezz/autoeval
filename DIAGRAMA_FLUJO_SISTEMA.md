# Diagrama de Flujo del Sistema - Plataforma de Autoevaluación TEC-UCT

## 🔄 Flujo Completo del Sistema

```
┌─────────────────────────────────────────────────────────────────┐
│                    ADMIN SUPREMO                                │
│  ┌──────────┐     ┌──────────┐     ┌──────────┐               │
│  │ Carreras │────→│ Docentes │────→│Asignaturas│               │
│  │  (CRUD)  │     │  (CRUD)  │     │  (CRUD)  │               │
│  └──────────┘     └──────────┘     └──────────┘               │
│       │                │                │                       │
│       │                │                │                       │
│       └────────────────┴────────────────┘                     │
│                          │                                      │
│                          ↓                                      │
│                   ┌──────────┐                                 │
│                   │Estudiantes│                                 │
│                   │  (CRUD)   │                                 │
│                   └──────────┘                                 │
│                          │                                      │
└──────────────────────────┼──────────────────────────────────────┘
                           │
                           ↓
┌─────────────────────────────────────────────────────────────────┐
│                      DOCENTE                                    │
│  ┌──────────┐     ┌──────────┐     ┌──────────┐               │
│  │Asignaturas│────→│ Rúbricas │────→│Estudiantes│               │
│  │ (Crear)   │     │  (CRUD)  │     │ (Cargar)  │               │
│  └──────────┘     └──────────┘     └──────────┘               │
│       │                │                │                       │
│       │                │                │                       │
│       └────────────────┴────────────────┘                     │
│                          │                                      │
│                          ↓                                      │
│              ┌───────────────────────┐                         │
│              │  Autoevaluaciones     │                         │
│              │  (Validar/Ajustar)   │                         │
│              │  (Reiniciar) ✅ NUEVO │                         │
│              └───────────────────────┘                         │
│                          │                                      │
│                          ↓                                      │
│              ┌───────────────────────┐                         │
│              │      Reportes          │                         │
│              │   (CSV, PDF)           │                         │
│              └───────────────────────┘                         │
└─────────────────────────────────────────────────────────────────┘
                           │
                           ↓
┌─────────────────────────────────────────────────────────────────┐
│                    ESTUDIANTE                                   │
│  ┌──────────┐     ┌──────────┐     ┌──────────┐               │
│  │Asignaturas│────→│ Rúbricas │────→│Autoeval. │               │
│  │ (Ver)     │     │  (Ver)   │     │ (Realizar)│               │
│  └──────────┘     └──────────┘     └──────────┘               │
│       │                │                │                       │
│       │                │                │                       │
│       └────────────────┴────────────────┘                     │
│                          │                                      │
│                          ↓                                      │
│              ┌───────────────────────┐                         │
│              │  Autoevaluación       │                         │
│              │  Estado:              │                         │
│              │  - en_proceso        │                         │
│              │  - completada ✅      │                         │
│              │  - incompleta ⚠️     │                         │
│              └───────────────────────┘                         │
│                          │                                      │
│                          ↓                                      │
│              ┌───────────────────────┐                         │
│              │    Resultados         │                         │
│              │  (Nota Final)         │                         │
│              └───────────────────────┘                         │
└─────────────────────────────────────────────────────────────────┘
```

## 📊 Flujo de Autoevaluación

```
ESTUDIANTE
    │
    ├─→ Iniciar Autoevaluación
    │     │
    │     ├─→ ¿Ya completada? → ❌ NO puede volver a realizarla
    │     │
    │     ├─→ ¿Hay pendiente? → ⚠️ Contactar al docente
    │     │
    │     └─→ ✅ Crear nueva autoevaluación
    │           │
    │           ├─→ Estado: "en_proceso"
    │           │
    │           ├─→ Realizar autoevaluación (5 minutos)
    │           │     │
    │           │     ├─→ Finalizar → Estado: "completada" ✅
    │           │     │     │
    │           │     │     └─→ NO puede volver a realizarla
    │           │     │
    │           │     └─→ Tiempo agotado → Estado: "incompleta" ⚠️
    │           │           │
    │           │           └─→ DOCENTE puede reiniciar ✅ NUEVO
    │           │                 │
    │           │                 └─→ Estado vuelve a "en_proceso"
    │           │                       │
    │           │                       └─→ ESTUDIANTE puede volver a intentar
    │           │
    │           └─→ DOCENTE valida y ajusta nota
    │                 │
    │                 └─→ ESTUDIANTE ve nota final
```

## 🔐 Matriz de Permisos

| Funcionalidad | Admin Supremo | Docente | Estudiante |
|---------------|---------------|---------|------------|
| **Carreras** | ✅ CRUD | ❌ | ❌ |
| **Docentes** | ✅ CRUD | ❌ | ❌ |
| **Asignaturas** | ✅ CRUD | ✅ Crear (solo su carrera) | ❌ |
| **Rúbricas** | ❌ | ✅ CRUD (sus asignaturas) | ❌ |
| **Estudiantes** | ✅ CRUD | ✅ Cargar (solo su carrera) | ❌ |
| **Autoevaluaciones** | ❌ | ✅ Validar/Ajustar/Reiniciar | ✅ Realizar (una vez) |
| **Reportes** | ❌ | ✅ Generar | ❌ |
| **Notas** | ❌ | ✅ Ajustar | ✅ Ver (propias) |

## 🔄 Flujo de Validaciones

### Admin Supremo → Docente
```
1. Crear Docente
   ↓
2. Asociar a Carrera (obligatorio)
   ↓
3. Docente debe cambiar contraseña en primer login
   ↓
4. Docente puede crear asignaturas (solo su carrera) ✅ CORREGIDO
```

### Docente → Estudiante
```
1. Docente crea Asignatura (solo su carrera) ✅ CORREGIDO
   ↓
2. Docente crea Rúbrica para la asignatura
   ↓
3. Docente carga Estudiantes (validación: carrera) ✅ CORREGIDO
   ↓
4. Estudiante puede iniciar autoevaluación
```

### Estudiante → Autoevaluación
```
1. Estudiante inicia autoevaluación
   ↓
2. Verificar que no esté completada ✅ NUEVO
   ↓
3. Verificar que no haya pendiente ✅ NUEVO
   ↓
4. Realizar autoevaluación (5 minutos)
   ↓
5. Finalizar → Estado: "completada" ✅ NUEVO
   ↓
6. NO puede volver a realizarla ✅ NUEVO
```

### Docente → Autoevaluación
```
1. Docente ve autoevaluaciones de sus asignaturas
   ↓
2. Si está "incompleta" → Puede reiniciar ✅ NUEVO
   ↓
3. Si está "completada" → Puede ajustar nota
   ↓
4. Estudiante ve nota final
```

## ✅ Validaciones Implementadas

### Validaciones de Integridad

1. ✅ **Docente-Carrera**: Docente solo puede crear asignaturas para su propia carrera
2. ✅ **Estudiante-Carrera**: Estudiantes deben pertenecer a la carrera de la asignatura
3. ✅ **Docente-Asignatura**: Docente solo puede gestionar sus propias asignaturas
4. ✅ **Estudiante-Asignatura**: Estudiante solo puede ver asignaturas a las que está asignado
5. ✅ **Autoevaluación-Completada**: Estudiante no puede repetir autoevaluaciones completadas
6. ✅ **Autoevaluación-Pendiente**: Estudiante no puede iniciar si hay una pendiente

### Validaciones de Negocio

1. ✅ **Primera Vez**: Docentes y estudiantes deben cambiar contraseña en primer login
2. ✅ **Tiempo Límite**: Autoevaluaciones tienen límite de 5 minutos
3. ✅ **Estado Incompleta**: Docente puede reiniciar autoevaluaciones incompletas
4. ✅ **Estado Completada**: Autoevaluaciones completadas no se pueden modificar

## 🎯 Flujo Ideal del Sistema

### Configuración Inicial (Admin Supremo)
```
1. Crear Carreras
   ↓
2. Crear Docentes (asociados a carreras)
   ↓
3. Crear Asignaturas (validar docente-carrera)
   ↓
4. Crear Estudiantes (asociados a carreras)
```

### Configuración Académica (Docente)
```
1. Ver/Crear Asignaturas (solo su carrera)
   ↓
2. Crear Rúbricas para asignaturas
   ↓
3. Cargar Estudiantes a asignaturas (validar carrera)
```

### Proceso de Autoevaluación (Estudiante)
```
1. Ver asignaturas disponibles
   ↓
2. Iniciar autoevaluación (verificar que no esté completada)
   ↓
3. Realizar autoevaluación (5 minutos)
   ↓
4. Finalizar → Estado: "completada"
   ↓
5. Ver nota final (después de ajuste docente)
```

### Validación (Docente)
```
1. Ver autoevaluaciones completadas
   ↓
2. Ajustar notas si es necesario
   ↓
3. Ver autoevaluaciones incompletas
   ↓
4. Reiniciar autoevaluaciones pendientes
   ↓
5. Generar reportes
```

## 📈 Estado del Sistema

### ✅ Implementado y Funcional
- Separación clara de roles y permisos
- Validaciones cruzadas entre entidades
- Prevención de autoevaluaciones duplicadas
- Reinicio de autoevaluaciones incompletas
- Carga masiva de estudiantes y docentes
- Filtros y búsquedas básicas
- Cambio de contraseña obligatorio

### ⚠️ Mejoras Sugeridas (Futuro)
- Sistema de notificaciones
- Búsqueda avanzada
- Dashboard más completo
- Auditoría de acciones
- Vista previa de asignaturas para estudiantes

---

**El sistema está funcional y listo para producción con las correcciones implementadas.**

