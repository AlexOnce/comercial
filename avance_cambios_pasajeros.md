# Avance de Cambios - Sistema Comercial de Datos

Este archivo documenta las correcciones y mejoras realizadas el día de hoy para resolver la falla en el guardado de pasajeros y ajustar los cálculos a tarifas sin DUA.

---

## 1. Corrección del Guardado de Pasajeros (Falla Reactiva)

### Diagnóstico
El registro masivo de pasajeros utiliza **Livewire** en el servidor y **Alpine.js** en el navegador, enlazando la variable `$cantidades` mediante `@entangle`. Al incrementar, decrementar o tipear cantidades, Alpine.js modificaba las propiedades internas del objeto, pero sin cambiar la referencia principal del objeto en JavaScript. Por este motivo, Livewire no detectaba los cambios, enviaba un arreglo vacío al servidor al guardar, borrando los detalles existentes y guardando los totales del vuelo en `0`.

### Solución
Se actualizó el archivo de la vista **`resources/views/filament/pages/registro-pasajeros.blade.php`** para forzar una copia/reasignación superficial del objeto en cada cambio:
* **Incremento/Decremento**: Se añadió `this.cantidades = { ...this.cantidades };` a las funciones `increment(key)` y `decrement(key)`.
* **Entrada de Texto**: Se añadió `@input="cantidades = { ...cantidades }"` al elemento `<input type="number">`.

Esto garantiza que cada cambio se sincronice con el servidor y se guarde correctamente al hacer clic en "Guardar Pasajeros del Vuelo".

---

## 2. Ajuste del Costo de Tarifas sin DUA (15 BOB)

Se restaron **15 BOB** (monto correspondiente al Derecho de Uso de Aeropuerto - DUA) de la tarifa de boleto de todos los pasajeros en sus cálculos de ingresos y recaudación, excepto para la categoría de infantes (`INF`) que no tiene este cargo.

Se actualizaron los siguientes componentes:

* **`app/Models/Vuelo.php`** (Método `calcularTotales`): Carga la relación de tipo de pasajero y descuenta 15 BOB de la recaudación del vuelo en la base de datos para no-infantes.
* **`app/Filament/Pages/RegistroPasajeros.php`** (Método `getViewData`): Descuenta los 15 BOB antes de mandar las tarifas a la cuadrícula de captura. Esto permite ver los totales correctos y confirmarlos con el SweetAlert en tiempo real.
* **`app/Filament/Resources/DetalleVueloPasajeros/Tables/DetalleVueloPasajerosTable.php`**: Descuenta los 15 BOB en la columna de recaudación y en el sumador del total general en el listado general de pasajeros.
* **`app/Filament/Resources/Vuelos/RelationManagers/DetalleVueloPasajerosRelationManager.php`**: Aplica el descuento de 15 BOB en la columna de monto recaudado dentro del detalle de cada vuelo.

---

## 3. Unificación de las Matrices de Tarifas

Para simplificar la administración:
* Se reemplazó el archivo **`resources/views/filament/pages/estructura-tarifaria.blade.php`** con el diseño y lógica sin DUA.
* Se eliminaron los archivos redundantes **`app/Filament/Pages/MatrizTarifariaConSinDuas.php`** y **`resources/views/filament/pages/matriz-tarifaria-con-sin-duas.blade.php`**.

Ahora el sistema opera bajo una única matriz limpia de tarifas netas sin DUA.

---

*Nota: Se ejecutó `php artisan view:clear` tras los cambios para refrescar la compilación de vistas en el servidor.*

---

## 4. Mejoras de Interfaz y Estructura Completa de Tarifas (EPTAM 2026)

### A. Barra de Navegación (Navbar) y Logo
* **Buscador Global:** Se removió el input de búsqueda central desactivando la búsqueda global (`->globalSearch(false)` en `AdminPanelProvider.php`).
* **Branding del Navbar:** Se insertó el nombre del proyecto **"Comercial"** y el logo oficial de la institución (`logotam.png`) alineados a la izquierda de la barra superior.
* **Branding de Barra Lateral (Sidebar):** Se unificó el logo para mantener consistencia visual.

### B. Reordenamiento del Panel de Inicio (Dashboard)
* Se reestructuró la página principal para que los KPIs globales (PAX, Ingresos, Rentabilidad Neta) aparezcan siempre al inicio de todo.
* Inmediatamente debajo se colocaron lado a lado los gráficos principales: **Ingresos y Costos por Ruta** e **Ingresos por Clases Tarifarias**.

### C. Base de Datos y Migraciones
* Se solucionaron errores de tablas inexistentes tras realizar un refresh (`registros_combustible` y `tarifas_combustible`) ejecutando las 10 migraciones que estaban pendientes en el proyecto.

### D. Matriz Tarifaria Oficial (31 Columnas y 372 Tarifas)
* **Datos Completos:** Se rediseñó el sembrador `TarifasComercialSeeder.php` para incorporar el desglose total de **31 columnas** combinando clases (`B, H, K, L, M, N, O, P, Q, T, U, V, W, S`) y categorías de pasajeros (`ADT, CHD, INF, SENIOR, DISC`), insertando las **372 tarifas reales** de la tabla oficial EPTAM 2026 para las 12 rutas.
* **Orden de Rutas (Filas):** Se asignó un `sort_order` explícito durante el sembrado para que la matriz siga el orden original (CBB-LPB a CIJ-CBB).
* **Orden de Columnas (Grupos y Clases):** Se asignó prioridad de orden (`sort`) a los grupos y se configuró ordenamiento alfabético en el modelo `GrupoTarifario` para las letras de clase.
* **Orden de Subcolumnas (Pasajeros):** Se ordenaron las subcategorías en `EstructuraTarifaria.php` mediante un mapeo estricto (`ADT -> CHD -> INF` y `SENIOR -> DISC`).

