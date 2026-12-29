# 📖 Manual de Usuario

Este manual te ayudará a comprender cómo navegar y utilizar todas las funciones del sistema **RAVAD Ledger**.

## 1. Acceso y Seguridad

El sistema está protegido para garantizar la privacidad de tus datos.

- **Inicio de Sesión**: Ingresa tu usuario y contraseña en la pantalla principal.
- **Cierre de Sesión**: Usa el menú desplegable en la esquina superior derecha (donde aparece tu nombre) para salir del sistema de forma segura.
- **Gestión de Usuarios**: Accede al módulo **Usuarios** en la barra lateral para crear nuevas cuentas o cambiar contraseñas.

- **Actividad Reciente**: Los últimos 5 movimientos registrados.

## 3. Tablas Interactivas (DataTables)

Todas las tablas principales del sistema ahora son interactivas:

- **Buscador**: Escribe cualquier texto en el cuadro superior derecho de la tabla para filtrar resultados al instante.
- **Paginación**: Navega entre grupos de 10, 25 o más registros usando los botones al pie de la tabla.
- **Ordenamiento**: Haz clic en los encabezados de las columnas (ej. "Persona", "Monto") para ordenar la información de mayor a menor o viceversa.

## 4. Registro General (Libro Mayor)

Para gestionar tus finanzas diarias:

- **Nuevo Registro**: Haz clic en el botón azul de la barra superior. Llena la fecha, concepto y el monto (Ingreso o Egreso).
- **Búsqueda y Filtros**: Puedes filtrar por texto o por mes/año para encontrar movimientos específicos.
- **Fotos de Facturas**:
  - Haz clic en el icono de la **cámara** para subir una foto de la factura recibida.
  - Haz clic en el icono de la **imagen** para ver la factura ya cargada.

## 5. Módulo Pro-Luz

Gestión específica de aportaciones:

- **Pago de Aportación**: Haz clic en el icono de "pago" (billete) junto al nombre de la persona para registrar su aporte del mes.
- **Sincronización**: Cuando termines de recaudar el mes, usa el botón **Sincronizar** para pasar el total recaudado al Registro General automáticamente.
- **Administrar Personas**: Accede a esta vista para agregar nuevas personas o desactivar las que ya no aportan (esto no borra su historial).

## 6. Reportes y Exportación

El sistema cuenta con estos tipos de reportes avanzados:

- **Detallado de Movimientos**: El listado completo de transacciones con saldos calculados.
- **Mensual de Aportaciones (Pro-Luz)**: Tabla comparativa de quién ha pagado cada mes del año.
- **Resumen Anual**: Totales agregados mes a mes para una visión global del año.
- **Aportaciones por Mes de Creación (created_at)**: Aportaciones Pro-Luz agrupadas por el mes/año de su `created_at` (fecha de creación en la base de datos), no por el mes de pago (`mes_correspondiente`).

### Cómo Exportar:

En cada pantalla de reporte verás los botones de **Excel** y **PDF**. Al hacer clic, el archivo se descargará automáticamente a tu computadora.

---

> [!TIP]
> **Modo Oscuro**: Puedes cambiar entre modo claro y oscuro usando el icono de la luna/sol en la esquina superior derecha de cualquier página.
