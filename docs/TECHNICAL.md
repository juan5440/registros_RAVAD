# 💻 Documentación Técnica

Esta sección detalla la arquitectura, las tecnologías, la base de datos y los flujos principales del sistema **RAVAD Ledger**.

> 📌 Ver también: [Tecnologías utilizadas](TECNOLOGIAS.md) · [Manual de Instalación](INSTALL.md) · [Manual de Usuario](USER_MANUAL.md)

## 1. Visión General

RAVAD Ledger es un sistema de gestión financiera (ingresos/egresos), con un módulo especial de **aportaciones Pro-Luz**, que permite generar reportes en Excel/PDF. Está construido con PHP puro (sin frameworks), MySQL/MariaDB como base de datos, y una interfaz basada en Bootstrap 5 + jQuery + DataTables. Todas las librerías externas están incluidas localmente en `public/vendor/` para funcionar offline.

## 2. Arquitectura

El sistema es **modular**: cada funcionalidad vive en su propio módulo bajo `modules/`, con una plantilla común (`includes/header.php` y `includes/footer.php`).

```mermaid
flowchart TD
    A[Cliente / Navegador] --> B[Apache + PHP]
    B --> C{Autenticación<br/>includes/auth_check.php}
    C -->|Sin sesión| D[auth/login.php]
    D --> E[Procesar login<br/>auth/process_login.php]
    E -->|Credenciales válidas| F[Sesión PHP iniciada]
    F --> G[Redirigir al módulo]
    C -->|Sesión válida| G
    G --> H[modules/dashboard/index.php]
    G --> I[modules/general/index.php]
    G --> J[modules/pro_luz/index.php]
    G --> K[modules/reportes/index.php]
    H --> L[(MySQL)]
    I --> L
    J --> L
    K --> L
```

Estructura de directorios:

```
.
├── index.php                  # Punto de entrada (Registro General)
├── database.sql               # Esquema e importación de la BD
├── config/db.php              # Conexión PDO a MySQL
├── includes/                  # header.php, footer.php, functions.php, auth_check.php
├── modules/                   # dashboard, general, pro_luz, reportes, usuarios, asistencia, inventario
└── public/                    # vendor (js/css/webfonts), estilos y scripts
```

## 3. Base de Datos (MySQL)

Esquema definido en `database.sql`. Tablas principales:

### `movimientos`

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | INT PK | Identificador único. |
| `fecha` | DATE | Fecha del movimiento. |
| `factura` | VARCHAR(50) | Referencia de factura (opcional). |
| `detalle` | VARCHAR(255) | Concepto del movimiento. |
| `debe` | DECIMAL(10,2) | Importe como ingreso. |
| `haber` | DECIMAL(10,2) | Importe como egreso. |
| `saldo` | DECIMAL(10,2) | Saldo resultante. |
| `origen` | VARCHAR(50) | Origen del registro (`general` por defecto). |
| `foto_factura` | VARCHAR(255) | Nombre del archivo de la foto (opcional). |
| `created_at` | TIMESTAMP | Fecha de creación del registro (por defecto `CURRENT_TIMESTAMP`). |

### `personas`

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | INT PK | Identificador. |
| `nombre` | VARCHAR(100) | Nombre de la persona. |
| `activo` | BOOLEAN | Baja lógica (no se borra el registro). |
| `created_at` | TIMESTAMP | Fecha de creación. |

### `pro_luz`

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | INT PK | Identificador. |
| `fecha` | DATE | Fecha del pago/aportación. |
| `persona_id` | INT FK → `personas.id` | Persona a la que pertenece. |
| `monto` | DECIMAL(10,2) | Monto aportado. |
| `mes_correspondiente` | TINYINT | Mes correspondiente al pago. |
| `anio_correspondiente` | INT | Año correspondiente al pago. |
| `procesado` | BOOLEAN | 0 = pendiente de sincronización, 1 = sincronizado. |
| `created_at` | TIMESTAMP | Fecha de creación del registro. |

### `usuarios`

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | INT PK | Identificador. |
| `username` | VARCHAR(50) | Único. |
| `password` | VARCHAR(255) | Hash (`password_hash()`). |
| `nombre_completo` | VARCHAR(100) | Nombre visible. |
| `ultimo_acceso` | DATETIME | Último acceso. |
| `created_at` | TIMESTAMP | Fecha de creación. |

### Otras tablas

- `lideres`: `id`, `nombre`, `activo`, `created_at`.
- `reuniones`: `id`, `fecha`, `titulo`, `descripcion`, `created_at`.
- `asistencia_reuniones`: `id`, `reunion_id`, `lider_id`, `estado` (0=Falta, 1=Asistió, 2=Justificado), `observaciones`, `created_at`.
- `inventario`: campos de descripción del ítem (`area`, `codigo`, `n_item`, `tipo`, `marca`, `modelo`, `numero_serie`, `descripcion`, `categoria`, `cantidad`, `estado`, `material`, `ubicacion`, `costo`, `valor`, `fecha_ingreso`, `fecha_compra`, `observaciones`) + `created_at`.

## 4. Seguridad y Sesiones

- **Middleware de sesión**: `includes/auth_check.php` se incluye en las cabeceras (`includes/header.php`) para validar que exista sesión activa; en caso contrario redirige al login.
- **Login**: `auth/login.php` + `auth/process_login.php` validan usuario/contraseña con `password_verify()` y abren la sesión con `session_start()`.
- **Contraseñas**: se almacena con `password_hash()` (algoritmo por defecto de PHP).
- **Sentencias preparadas**: toda la interacción con MySQL usa PDO con parámetros bindeados (evita inyección SQL).
- **Baja lógica**: en lugar de eliminar registros (p. ej., personas), se usa la columna `activo`.

## 5. Tecnologías

Ver [docs/TECNOLOGIAS.md](TECNOLOGIAS.md) para la lista completa con versiones y usos.

## 6. Gestión de Activos (Modo Offline)

Todas las librerías externas están en `public/vendor/`:

- Bootstrap 5 (CSS/JS) → layout y componentes.
- jQuery 3.7.1 → utilidades comunes.
- DataTables → tablas interactivas.
- Chart.js → gráficas del Dashboard.
- SweetAlert2 → alertas y confirmaciones.
- SheetJS (xlsx) y jsPDF + autotable → exportación a Excel/PDF en el cliente.

No se deben usar CDNs externos.

## 6.1. Subsistema de Reportes Estándar

Los reportes mensuales usan una plantilla única para Excel y PDF:

- `public/templates/Reporte_Estandar_RAVAD.xlsx`: plantilla base con los dos logos (`public/img/logo_rios_de_agua_viva.png`, `public/img/logo_ad.png`), estilos, anchos de columna, configuración de impresión y bloque de firmas (solo cargos + líneas de nombre y firma).
- `includes/reporte_estandar.php`: obtiene los datos del reporte (`movimientos`, `pro_luz_mensual`, `aportaciones_por_mes`), construye `xl/worksheets/sheet1.xml` dinámicamente (título con el mes en negrita, datos, totales y firmas) y sustituye esa hoja dentro de la plantilla usando `ZipArchive`, conservando los logos y estilos.
- `modules/reportes/exportar_excel.php`: endpoint autenticado que descarga el `.xlsx` estándar.
- `public/js/reporte_estandar.js` + `public/js/logos_base64.js`: generan el PDF con `jsPDF` + `autoTable`, dibujando los mismos logos, el título con el mes, la tabla y las firmas por cargo.

El encabezado es siempre el mismo; el único texto variable es el mes (o «TODO EL AÑO» en los reportes anuales) y el año.

## 7. Mejores Prácticas Implementadas

- **Baja Lógica** en lugar de borrado físico.
- **Sanitización**: `htmlspecialchars()` en la salida HTML; sentencias preparadas (PDO) en todas las consultas.
- **Responsividad**: rejilla de Bootstrap 5.
- **Modo Oscuro**: soportado vía variables CSS.

## 8. Diagramas de Flujo

### 8.1. Autenticación

```mermaid
flowchart TD
    A[Visitar URL del sistema] --> B[Página de login]
    B --> C[Ingresar usuario y contraseña]
    C --> D{Credenciales válidas?}
    D -- No --> B
    D -- Sí --> E[Iniciar sesión PHP<br/>auth/process_login.php]
    E --> F[Redirigir al módulo<br/>Dashboard / Registro General]
    F --> G{Abrir otra página}
    G --> H{include auth_check.php}
    H -- Sin sesión --> B
    H -- Con sesión --> I[Página protegida]
```

### 8.2. Registro General (Libro Mayor)

```mermaid
flowchart TD
    A[Login correcto] --> B[Registro General<br/>modules/general/index.php]
    B --> C[Completar formulario:<br/>fecha, detalle, ingreso/egreso]
    C --> D[Guardar en movimientos<br/>save.php]
    D --> E[Recalcular saldos<br/>recalculateSaldos]
    E --> F[Mostrar movimiento en tabla]
```

### 8.3. Sincronización Pro-Luz

```mermaid
flowchart TD
    A[Sync Pro-Luz<br/>sync.php] --> B[Consultar pro_luz<br/>WHERE procesado = 0]
    B --> C{Hay registros<br/>pendientes?}
    C -- No --> D[Fin]
    C -- Sí --> E[Crear movimientos<br/>con origen = pro_luz]
    E --> F[Actualizar procesado = 1]
    F --> D
```

### 8.4. Generación de un reporte

```mermaid
flowchart TD
    A[Navegar a Reportes] --> B[Seleccionar reporte]
    B --> C[PHP consulta la BD<br/>por created_at / mes]
    C --> D[Renderizar tabla HTML]
    D --> E[Botón Excel]
    D --> F[Botón PDF]
    E --> G[SheetJS genera .xlsx]
    F --> H[jsPDF genera .pdf]
```

---

*Documento técnico del sistema RAVAD Ledger.*
