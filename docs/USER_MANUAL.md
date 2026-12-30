# 📖 Manual de Usuario

Este manual te ayudará a comprender cómo navegar y utilizar todas las funciones del sistema **RAVAD Ledger**.

> 📌 Ver también: [Guía de Instalación](INSTALL.md) · [Documentación Técnica](TECHNICAL.md) · [Tecnologías utilizadas](TECNOLOGIAS.md)

## 1. Acceso y Seguridad

- **Inicio de Sesión**: Ingresa tu usuario y contraseña en la pantalla principal (usuario por defecto: `admin` / `admin`).
- **Cierre de Sesión**: Usa el menú desplegable en la esquina superior derecha (donde aparece tu nombre) para salir del sistema de forma segura.
- **Gestión de Usuarios**: Accede al módulo **Usuarios** en la barra lateral para crear nuevas cuentas o cambiar contraseñas.

## 2. Navegación

El sistema usa una barra lateral con los módulos:

- **Dashboard**: Visualizaciones y KPIs de las finanzas.
- **Registro General**: Libro mayor de movimientos (ingresos/egresos).
- **Aportaciones Pro-Luz**: Gestión de aportaciones y personas.
- **Reportes**: Generación de reportes (Excel/PDF).
- **Usuarios**: Administración de cuentas.
- **Control de Asistencia**: Reuniones y asistencia de líderes.
- **Inventario**: Gestión de inventario.

## 3. Módulo Dashboard

- Muestra KPIs (totales del período, balance) y gráficas (Chart.js) de ingresos/egresos.
- Permite filtrar por año para ver estadísticas por año.

## 4. Registro General (Libro Mayor)

Para gestionar tus finanzas diarias:

- **Nuevo Registro**: Haz clic en el botón azul de la barra superior. Llena la fecha, el concepto (detalle) y el monto: indica si es **Ingreso** (`debe`) o **Egreso** (`haber`).
- **Búsqueda y Filtros**: Puedes filtrar por texto o por mes/año para encontrar movimientos específicos.
- **Fotos de Facturas**:
  - Haz clic en el icono de la **cámara** para subir una foto de la factura recibida.
  - Haz clic en el icono de la **imagen** para ver la factura ya cargada.

## 5. Módulo Pro-Luz

Gestión específica de aportaciones:

- **Pago de Aportación**: Haz clic en el icono de "pago" (billete) junto al nombre de la persona para registrar su aporte del mes.
- **Sincronización**: Cuando termines de recaudar el mes, usa el botón **Sincronizar** para pasar el total recaudado al Registro General automáticamente (se crean los movimientos correspondientes).
- **Administrar Personas**: Accede a esta vista para agregar nuevas personas o desactivar las que ya no aportan (esto no borra su historial).

## 6. Reportes y Exportación

El sistema cuenta con estos tipos de reportes avanzados:

- **Detallado de Movimientos**: El listado completo de transacciones con saldos calculados.
- **Mensual de Aportaciones (Pro-Luz)**: Tabla comparativa de quién ha pagado cada mes del año.
- **Resumen Anual**: Totales agregados mes a mes para una visión global del año.
- **Aportaciones por Mes de Creación (created_at)**: Aportaciones Pro-Luz agrupadas por el mes/año de su `created_at` (fecha de creación en la base de datos), no por el mes de pago (`mes_correspondiente`).

### Cómo Exportar:

En cada pantalla de reporte verás los botones de **Excel** y **PDF**. Al hacer clic, el archivo se descargará automáticamente a tu computadora.

### 📄 Formato estándar de los reportes (Excel y PDF)

Todos los reportes mensuales comparten un formato estándar:

- **Encabezado fijo**: incluye los dos logos de la organización (AD y Ríos de Agua Viva) y el título **«LIBRO DE REGISTRO DE ENTRADAS Y SALIDAS [MES] RAVAD»**; **solo cambia el mes** (y el año) según el período seleccionado.
- **Tabla de datos**: Fecha, Factura, Detalle / Concepto, Ingreso, Egreso y Saldo, más la fila «Totales del Período».
- **Firmas**: al pie aparecen únicamente los cargos (**SECRETARIO, PASTOR, DIÁCONO, TESORERO**) y una línea para escribir **Nombre** y **Firma** en cada uno (sin nombres personales impresos).

> Los archivos Excel conservan los logos y la configuración de impresión porque se generan a partir de la plantilla `public/templates/Reporte_Estandar_RAVAD.xlsx`.

## 7. Usuarios

Desde el módulo **Usuarios** puedes crear nuevas cuentas y cambiar contraseñas. El usuario `admin` / `admin` es el acceso inicial.

## 8. Control de Asistencia

Gestiona reuniones, líderes y el estado de asistencia (asistió, faltó, justificado).

## 9. Inventario

Gestiona ítems del inventario (agregar, actualizar, eliminar, cambiar estado/cantidad).

## 10. Tablas Interactivas (DataTables)

Todas las tablas principales del sistema ahora son interactivas:

- **Buscador**: Escribe cualquier texto en el cuadro superior derecho de la tabla para filtrar resultados al instante.
- **Paginación**: Navega entre grupos de 10, 25 o más registros usando los botones al pie de la tabla.
- **Ordenamiento**: Haz clic en los encabezados de las columnas (ej. "Persona", "Monto") para ordenar la información de mayor a menor o viceversa.

## 11. Modo Oscuro

Puedes cambiar entre modo claro y oscuro usando el icono de la luna/sol en la esquina superior derecha de cualquier página.

---

## 🔄 Diagrama de Flujo General

```mermaid
flowchart TD
    A[Login admin] --> B[Menú lateral:<br/>Dashboard, Registro General,<br/>Pro-Luz, Reportes, Usuarios,...]
    B --> C[Seleccionar módulo]
    C --> D{Módulo}
    D --> E[Dashboard<br/>gráficas Chart.js]
    D --> F[Registro General<br/>entradas manuales]
    D --> G[Pro-Luz<br/>pagos y sincronización]
    D --> H[Reportes<br/>Excel/PDF]
    D --> I[Usuarios / Asistencia / Inventario]
    E --> J[Tablas con DataTables]
    F --> J
    G --> J
    H --> J
```

---

*Manual de usuario del sistema RAVAD Ledger.*
