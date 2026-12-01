# Sistema de Inventario

Sistema web integral de control de inventario y punto de venta para tiendas de abarrotes / minisuper, desarrollado en **PHP 8.1+ puro** (sin frameworks) con arquitectura **MVC**, **MySQL 8 / MariaDB** y **Bootstrap 5**.

---

## Módulos implementados

- **Dashboard:** Panel principal con resumen operativo.
- **Punto de Venta (POS) y Cajas:** Venta rápida, apertura/cierre de caja y control de movimientos de efectivo (`PosController`, `CajaController`).
- **Ventas y Clientes:** Historial de ventas, formas de pago y administración de clientes (`VentaController`, `ClienteController`).
- **Compras y Recepciones:** Órdenes de compra, proveedores y recepción de mercadería (`CompraController`, `RecepcionController`, `ProveedorController`).
- **Catálogo de Productos:** Productos, variantes, categorías, marcas, unidades de medida e impuestos (`ProductoController`, `CategoriaController`, `MarcaController`).
- **Inventario y Almacenes:** Control de existencias y movimientos / Kardex (`InventarioController`, `StockService`), ajustes de inventario (`AjusteInventarioController`), transferencias entre almacenes (`TransferenciaController`) y conteo físico (`ConteoFisicoController`).
- **Devoluciones:** Gestión de devoluciones (`DevolucionController`).
- **Reportes:** Generación y consulta de reportes (`ReporteController`).
- **Seguridad y Administración:** Usuarios, roles y permisos granulares, perfil de usuario, configuración del sistema y bitácora de auditoría (`UsuarioController`, `RolController`, `PerfilController`, `ConfiguracionController`).

---

## Seguridad

- Contraseñas hasheadas con `password_hash` / `bcrypt` (costo `12`).
- Consultas preparadas con **PDO** (`PDO_MySQL`) — prevención de inyección SQL.
- Protección **CSRF** en formularios POST (`Csrf.php`).
- `session_regenerate_id(true)` al iniciar sesión y cookies con `httponly` y `SameSite=Lax`.
- Bloqueo de cuenta tras `5` intentos fallidos durante `15` minutos (`MAX_LOGIN_ATTEMPTS`, `LOGIN_LOCKOUT_MINUTES`).
- Cabeceras HTTP de seguridad en `.htaccess` y escape de salida HTML con `htmlspecialchars`.
- Bitácora de auditoría (`Bitacora.php`).

---

## Requisitos

| Componente | Versión mínima |
|---|---|
| PHP | 8.1+ |
| MySQL | 8.0+ (o MariaDB 10.4+) |
| Servidor Web | Apache con `mod_rewrite` (ej. XAMPP 8.2+) |
| Extensiones PHP | `PDO`, `pdo_mysql`, `mbstring`, `json`, `openssl` |

---

## Instalación en XAMPP (Windows)

### 1. Clonar el repositorio

Clonar dentro de `htdocs`:

```bash
git clone https://github.com/CarlosHQ91/Sistema-de-Inventario.git C:\xampp\htdocs\inventario
```

### 2. Importar la base de datos y migraciones

1. Inicia **Apache** y **MySQL** desde el Panel de Control de XAMPP.
2. Abre **phpMyAdmin** (`http://localhost/phpmyadmin`) o la consola de MySQL.
3. Importa los scripts SQL en orden:
   ```text
   database/schema.sql
   database/seed.sql
   database/migracion_auditoria_fase2.sql
   database/migracion_cierre_caja.sql
   database/migracion_correcciones.sql
   ```

### 3. Configurar credenciales y entorno

1. Copia la plantilla de base de datos:
   ```bash
   copy config\database.example.php config\database.php
   ```
2. Edita `config/database.php` con tus credenciales locales:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_PORT', '3306');
   define('DB_NAME', 'inventario');
   define('DB_USER', 'tu_usuario');
   define('DB_PASS', 'tu_contraseña');
   define('DB_CHARSET', 'utf8mb4');
   ```
3. Ajusta `config/config.php` según tu entorno (`APP_URL`, `APP_ENV`, `APP_TIMEZONE`).

### 4. Habilitar `mod_rewrite` en Apache

En `C:\xampp\apache\conf\httpd.conf`, verifica que esté habilitado:

```apache
LoadModule rewrite_module modules/mod_rewrite.so
```

Y que `<Directory "C:/xampp/htdocs">` tenga `AllowOverride All`. Reinicia Apache después de guardar.

### 5. Acceder al sistema

```text
http://localhost/inventario/public/
```

---

## Estructura del proyecto

```text
inventario/
├── app/
│   ├── controllers/        # 23 controladores MVC (Auth, POS, Inventario, Ventas, Compras, Caja…)
│   ├── helpers/            # Auth, Bitacora, Csrf, Database, Helper, Router
│   ├── models/             # Modelos de acceso a datos (24 modelos)
│   ├── services/           # StockService
│   └── views/              # Vistas PHP y layouts
├── config/
│   ├── config.php          # Configuración global de la aplicación
│   └── database.example.php # Plantilla de conexión a MySQL (copiar a database.php)
├── database/
│   ├── schema.sql          # Esquema principal de la BD
│   ├── seed.sql            # Datos iniciales (roles, permisos, catálogo base)
│   └── migracion_*.sql     # Migraciones incrementales
├── public/
│   ├── index.php           # Punto de entrada único
│   ├── .htaccess           # Rewrite rules + cabeceras de seguridad
│   ├── assets/             # CSS y JS personalizados
│   └── uploads/            # Archivos subidos (ignorado en Git)
├── storage/
│   ├── logs/               # Logs locales (ignorado en Git)
│   └── backups/            # Respaldos locales (ignorado en Git)
└── README.md
```

---

## Licencia

Uso interno / educativo. Todos los derechos reservados.
