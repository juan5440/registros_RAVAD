# 🛠 Guía de Instalación

Guía completa para instalar y configurar el sistema **RAVAD Ledger** en un entorno local (XAMPP, WAMP o cualquier servidor con PHP 8+ y MySQL).

## 1. Requisitos Previos

| Requisito | Versión recomendada | Comentario |
|---|---|---|
| PHP | 8.0 o superior (con extensiones `pdo_mysql`, `session`, `gd` opcional) | Se incluye con XAMPP/WAMP. |
| MySQL / MariaDB | 5.7 o superior | Incluido con XAMPP/WAMP. |
| Servidor web | Apache 2.4+ | Incluido con XAMPP/WAMP. |
| Navegador | Chrome, Edge, Firefox (última versión) | Para usar el sistema y los reportes exportables. |

> **Nota**: el sistema está diseñado para funcionar **offline** (todas las librerías están incluidas en `public/vendor/`).

## 2. Instalación del servidor local (XAMPP o WAMP)

1. Descarga e instala [XAMPP](https://www.apachefriends.org/) (o [WAMP](https://www.wampserver.com/)) con las opciones por defecto (Apache, MySQL, PHP).
2. Abre el **XAMPP/WAMP Control Panel** e inicia los módulos **Apache** y **MySQL**.
3. Espera a que los indicadores de ambos módulos muestren estado en verde (running).

## 3. Preparación de los archivos

1. Clona o descarga el repositorio del sistema.
2. Copia la carpeta del proyecto (`registros_RAVAD`, o `registros_RAVAD` según el estado del repositorio) dentro del directorio `htdocs` de tu instalación (usualmente `C:\xampp\htdocs\` o `C:\wamp64\www\`).
3. La estructura esperada:

```
htdocs/
└── registros_RAVAD/          # Raíz del proyecto
    ├── index.php            # Punto de entrada (Registro General)
    ├── database.sql         # Esquema e importación de la BD
    ├── config/db.php        # Configuración de conexión
    ├── includes/            # header.php, footer.php, functions.php, auth_check.php
    ├── modules/             # dashboard, general, pro_luz, reportes, usuarios, asistencia, inventario
    └── public/              # vendor (js/css/webfonts), estilos y scripts
```

## 4. Configuración de la Base de Datos

1. Abre el **XAMPP/WAMP Control Panel** y asegúrate de que MySQL esté corriendo.
2. Accede a [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/) (o el puerto de tu servidor).
3. Crea una nueva base de datos llamada `registros_ravad`.
4. En la base de datos `registros_ravad`, ve a la pestaña **Importar** y selecciona el archivo `database.sql` (raíz del proyecto).
5. Haz clic en **Continuar** para crear las tablas y el usuario `admin` (ver sección 5).

> Si el esquema actual requiere ajustes, también existe `database_migration_sonido.sql` en la raíz del proyecto, pero el sistema ya incluye las tablas necesarias en `database.sql`.

## 5. Configuración de Conexión

El archivo `config/db.php` contiene las credenciales. Por defecto (XAMPP/WAMP con MySQL local):

```php
$host = 'localhost';
$db   = 'registros_ravad';
$user = 'root';
$pass = ''; // Contraseña por defecto en XAMPP/WAMP
```

Si cambiaste la contraseña de MySQL, actualízala en `config/db.php`.

## 6. Usuario inicial

El esquema crea un usuario de acceso:

- **Usuario**: `admin`
- **Contraseña**: `admin`

Puedes cambiar la contraseña desde el módulo **Usuarios** una vez iniciado el sistema con el usuario `admin`.

## 7. Permisos de archivos (Windows)

Asegúrate de que la carpeta `public/uploads/facturas/` tenga permisos de escritura, ya que se usan para guardar fotos de facturas.

## 8. Acceso al Sistema

Con Apache y MySQL corriendo:

1. Abre tu navegador y visita: [http://localhost/registros_RAVAD/](http://localhost/registros_RAVAD/)
2. Inicia sesión con `admin` / `admin`.
3. Si todo está correcto verás el menú lateral con: **Dashboard**, **Registro General**, **Aportaciones Pro-Luz**, **Reportes**, **Usuarios**, **Control de Asistencia** e **Inventario**.

## ✅ Verificación rápida

- [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/) muestra las tablas `movimientos`, `personas`, `pro_luz`, `usuarios`, etc.
- [http://localhost/registros_RAVAD/](http://localhost/registros_RAVAD/) muestra el login del sistema.
- El login con `admin` / `admin` redirige al Dashboard.

## ⚠️ Notas Importantes

- **Permisos de Escritura**: la carpeta de uploads de facturas debe ser escribible.
- **Modo Offline**: el sistema funciona sin internet (todas las librerías están en `public/vendor/`).
- **Reinicios**: si cambias `config/db.php`, reinicia Apache para que tome efecto.

---

*Documentación de instalación del sistema RAVAD Ledger.*
