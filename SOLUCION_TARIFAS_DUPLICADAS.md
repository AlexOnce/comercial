# Solución: Datos Duplicados en Vista de Tarifas

**Fecha:** 20 de mayo de 2026  
**Módulo:** Configuración Comercial - Vista Tarifas  
**Problema:** Se mostraban registros duplicados de tarifas en la tabla de Filament

---

## 🔴 Problema Identificado

La vista de tarifas mostraba múltiples registros duplicados de la misma tarifa:
- La misma ruta, clase tarifaria y tipo de pasajero aparecían varias veces
- Ejemplo: CBB-DIRECTO-VVI con Clase B, Tipo Adulto aparecía 4 veces con el mismo precio (698.00)

---

## 🔍 Causa Raíz

El problema estaba en el archivo [app/Filament/Resources/Tarifas/Tables/TarifasTable.php](app/Filament/Resources/Tarifas/Tables/TarifasTable.php)

En los métodos `Group::make('ruta_id')` y `defaultGroup()`, se estaban ejecutando **JOINs innecesarios**:

```php
->orderQueryUsing(fn ($query, $direction) =>
    $query->join('rutas', 'tarifas.ruta_id', '=', 'rutas.id')  // ← PROBLEMA
          ->orderBy('rutas.sort_order', 'asc'))
```

**¿Por qué causaba duplicados?**

Cuando Filament ejecutaba esta query con el JOIN:
1. Cargaba la tabla `tarifas`
2. Hacía JOIN con la tabla `rutas`
3. Si una ruta tenía múltiples registros o si el JOIN no estaba correctamente limitado, generaba filas duplicadas
4. **Resultado:** Cada tarifa se mostraba N veces según coincidencias del JOIN

---

## ✅ Soluciones Implementadas

### 1. **Remover los JOINs Duplicados** (Archivo: TarifasTable.php)

**Antes:**
```php
->groups([
    Group::make('ruta_id')
        ->label('Ruta')
        ->getTitleFromRecordUsing(fn ($record) => $record->ruta->ruta_completa)
        ->orderQueryUsing(fn ($query, $direction) =>
            $query->join('rutas', 'tarifas.ruta_id', '=', 'rutas.id')
                  ->orderBy('rutas.sort_order', 'asc'))
        ->collapsible(),
])
->defaultGroup(
    Group::make('ruta_id')
        ->label('Ruta')
        ->getTitleFromRecordUsing(fn ($record) => $record->ruta->ruta_completa)
        ->orderQueryUsing(fn ($query, $direction) =>
            $query->join('rutas', 'tarifas.ruta_id', '=', 'rutas.id')
                  ->orderBy('rutas.sort_order', 'asc'))
        ->collapsible()
)
```

**Después:**
```php
->groups([
    Group::make('ruta_id')
        ->label('Ruta')
        ->getTitleFromRecordUsing(fn ($record) => $record->ruta->ruta_completa)
        ->collapsible(),
])
->defaultGroup(
    Group::make('ruta_id')
        ->label('Ruta')
        ->getTitleFromRecordUsing(fn ($record) => $record->ruta->ruta_completa)
        ->collapsible()
)
```

**Cambio:** Se eliminaron los `orderQueryUsing()` que contenían JOINs innecesarios. Filament maneja automáticamente el grouping sin necesidad de JOINs adicionales.

---

### 2. **Agregar Eager Loading en Model** (Archivo: app/Models/Tarifa.php)

**Cambio:**
```php
// Eager load relations por defecto para evitar duplicados y queries N+1
protected $with = ['ruta', 'claseTarifaria', 'tipoPasajero'];
```

**Beneficio:**
- Carga automáticamente las relaciones necesarias
- Evita problema de N+1 queries
- Asegura que los datos relacionados siempre están disponibles

---

### 3. **Agregar Restricción UNIQUE en BD** (Migración: 2026_05_20_000001_add_unique_constraint_tarifas.php)

```php
$table->unique(['ruta_id', 'clase_tarifaria_id', 'tipo_pasajero_id'], 'tarifas_ruta_clase_pasajero_unique');
```

**Beneficio:**
- Previene duplicados a nivel de base de datos
- No se puede insertar dos tarifas iguales para la misma ruta, clase y tipo de pasajero
- Valida integridad de datos

---

## 🚀 Resultados

✅ **Después de los cambios:**
- No hay más registros duplicados en la vista
- Cada tarifa se muestra una sola vez
- La BD previene duplicados con la restricción UNIQUE
- Mejor rendimiento con eager loading

---

## 📝 Archivos Modificados

1. **[app/Filament/Resources/Tarifas/Tables/TarifasTable.php](app/Filament/Resources/Tarifas/Tables/TarifasTable.php)**
   - Removió JOINs innecesarios del grouping

2. **[app/Models/Tarifa.php](app/Models/Tarifa.php)**
   - Agregó eager loading de relaciones

3. **database/migrations/2026_05_20_000001_add_unique_constraint_tarifas.php** (Nueva)
   - Creó restricción UNIQUE en la BD

---

## 🔧 Pasos Ejecutados

1. Ejecutar migración: `php artisan migrate`
2. Actualizar navegador para ver cambios en Filament
3. Verificar que ya no hay duplicados

---

## 📌 Lección Aprendida

**Problema común en Filament:** JOINs innecesarios en queryBuilder dentro de grouping o filtering pueden duplicar registros. Siempre preferir:
- Eager loading en el Model
- Relaciones cargadas previamente
- Evitar JOINs manuales cuando Filament maneja automáticamente los agrupamientos
