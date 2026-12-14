# Registro de Avance - 11 de Mayo de 2026

Hoy se han completado hitos fundamentales para la operatividad del sistema de gestión aeronáutica, enfocándonos en la precisión de datos y la experiencia de usuario (UX).

### 1. Perfeccionamiento de la Matriz Tarifaria
- **Diseño "Sticky" (Paneles Congelados)**: Se implementó una vista tipo Excel donde las cabeceras (Familias/Clases) y las columnas de Ruta (Origen/Destino) permanecen fijas al hacer scroll.
- **Columnas Dinámicas**: La matriz ahora es inteligente; solo muestra las columnas de tipos de pasajeros (ADT, CHD, S, etc.) que realmente tienen una tarifa cargada para cada clase, limpiando visualmente el reporte.
- **Orden Personalizado**: Se añadió un campo `sort` a los Grupos Tarifarios para permitir que el administrador decida el orden exacto de aparición en la matriz (ej. dejar los descuentos al final).

### 2. Gestión de Pasajeros y Tarifas
- **Códigos Duplicados**: Se eliminó la restricción de unicidad en los códigos de pasajeros. Ahora es posible registrar "Senior (S)" y "Discapacitado (S)" como entidades separadas con el mismo código, permitiendo que compartan columna en los reportes pero mantengan trazabilidad individual.
- **Agrupación en Reportes**: El sistema agrupa automáticamente los pasajeros con el mismo código en una sola columna en las vistas matriciales.

### 3. Módulo de Vuelos y Operaciones
- **Automatización de Cálculos**: El modelo `Vuelo` ahora calcula automáticamente el **Total PAX** y el **Ingreso Total** cada vez que se guarda o edita un registro.
- **Formulario Inteligente**: Se implementaron selectores dependientes. Al registrar pasajeros en un vuelo, el sistema solo permite elegir tipos de pasajeros que tengan una tarifa válida para la ruta y clase seleccionada, eliminando errores de carga.
- **Manifiesto Detallado**: Se añadió una tabla de detalle dentro de cada vuelo que muestra la recaudación específica por cada grupo de pasajeros.

### 4. Nuevos Reportes Gerenciales
- **Reporte de Pasajeros (Tabla)**: Una vista global para auditar todos los movimientos con filtros avanzados por fecha, ruta y clase.
- **Movimiento de Pasajeros (Matriz)**: Una nueva herramienta poderosa que muestra la ocupación de los vuelos en formato de matriz, permitiendo ver de un vistazo cuántos pasajeros de cada tipo viajaron en cada vuelo y ruta.

---
**Estado del Proyecto:** Operativo para carga de datos 2026.
**Próximo paso sugerido:** Implementación de exportación a PDF/Excel de los reportes matriciales.
