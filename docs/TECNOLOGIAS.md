# 🔧 Tecnologías Utilizadas

Este documento lista todas las tecnologías, versiones aproximadas y el lugar donde se utilizan dentro del sistema **RAVAD Ledger**.

## 📋 Resumen de tecnologías

| Categoría | Tecnología | Versión / Detalle | Uso en el sistema |
|---|---|---|---|
| Backend | PHP | 8.x (nativo, sin frameworks) | Lógica de negocio, PDO, sesiones, `password_hash()`. |
| Base de datos | MySQL / MariaDB | 8.x / 10.x | Almacenamiento de tablas (`movimientos`, `personas`, `pro_luz`, `usuarios`, etc.). |
| Servidor web | Apache (XAMPP/WAMP) | 2.4+ | Servicio web que ejecuta PHP y sirve los archivos estáticos. |
| Frontend | HTML5 | — | Estructura de páginas (PHP + HTML templated). |
| CSS | CSS3 + Bootstrap 5 | Bootstrap 5.3 | Layout, componentes, rejilla, tarjetas, formularios, modo oscuro. |
| JavaScript | jQuery | 3.7.1 | Selectores, eventos y utilidades comunes en las páginas. |
| Tablas interactivas | DataTables | 1.13 | Buscador, paginación, ordenamiento y búsqueda en tablas. |
| Gráficos | Chart.js | 4.x | Dashboard (gráficas de ingresos/egresos, barras, líneas). |
| Notificaciones | SweetAlert2 | 11.x | Diálogos/alertas (confirmaciones, mensajes). |
| Exportación Excel | SheetJS (xlsx) | 0.18+ | Exportar tablas a `.xlsx`. |
| Exportación PDF | jsPDF + autotable plugin | 2.x / 3.x | Exportar tablas a PDF. |
| Autenticación | Sesiones nativas de PHP | PHP 8.x | Login, logout y protección de páginas. |
| SQL | MySQL | — | Consultas con sentencias preparadas (PDO). |

## 📁 ¿Dónde se encuentran las librerías?

Todas las librerías externas están incluidas localmente en el sistema, para mantener el funcionamiento **offline**. La carpeta `public/vendor/` contiene:

- `public/vendor/js/`: jQuery, DataTables, Chart.js, SweetAlert2, SheetJS (xlsx), jsPDF y plugins.
- `public/vendor/css/`: Bootstrap 5 y fuentes de iconos (Font Awesome).
- `public/vendor/webfonts/`: Fuentes de iconos.

No se debe agregar ningún CDN externo en las páginas; el sistema debe seguir funcionando sin conexión a internet.

## 🧩 Integración con el backend

- El backend PHP se comunica con MySQL mediante **PDO** y sentencias preparadas (ver `config/db.php` y `includes/functions.php`).
- El frontend consume los datos de las páginas PHP mediante HTML + JS embebido (no hay API REST; la lógica corre en el servidor).
- Los reportes se generan **del lado del cliente**: los datos se envían en el HTML de la tabla y el botón Excel/PDF procesa la tabla en el navegador con SheetJS/jsPDF.

---

*Documento generado para el sistema RAVAD Ledger.*
