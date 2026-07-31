# 🏟️ EFI — Sistema de Gestión para Escuelas de Fútbol

**EFI** es una aplicación web de administración integral diseñada a medida para escuelas de fútbol y academias deportivas. Permite gestionar alumnos, tutores, categorías, pagos mensuales, comprobantes digitales y reportes — todo desde un panel seguro, moderno y totalmente responsive.

> Desarrollado con PHP nativo, MySQL y Bootstrap 5. Sin frameworks pesados. Pensado para correr en cualquier hosting compartido.

---

## 📋 Tabla de contenidos

- [¿Qué problema resuelve?](#-qué-problema-resuelve)
- [Funcionalidades por módulo](#-funcionalidades-por-módulo)
- [Tecnologías utilizadas](#-tecnologías-utilizadas)
- [Estructura del proyecto](#-estructura-del-proyecto)
- [Patrones de diseño](#-patrones-de-diseño)
- [Seguridad](#-seguridad)
- [Instalación](#-instalación)

---

## ❓ ¿Qué problema resuelve?

Las escuelas de fútbol pequeñas y medianas suelen manejar sus cobros, asistencias y datos de alumnos en papel, planillas de Excel o grupos de WhatsApp. Esto genera:

- **Deudas no registradas:** Se pierde el seguimiento de quién pagó y quién no.
- **Sin comprobantes:** No hay constancia formal del pago para el tutor.
- **Sin visibilidad:** No se sabe cuánto se recaudó en el mes ni quiénes son los principales deudores.
- **Información desorganizada:** Datos de alumnos, tutores y categorías dispersos.

**EFI centraliza todo esto** en un panel web accesible desde cualquier dispositivo, con roles diferenciados, comprobantes PDF y reportes exportables.

---

## 🗂️ Funcionalidades por módulo

### 🏠 Dashboard
- Tarjetas de estadísticas en tiempo real: jugadores activos, tutores, categorías y deudores.
- Recaudación del mes actual y del año completo.
- Gráfico de barras de ingresos por mes (Chart.js).
- Gráfico de torta de jugadores por categoría.
- Tabla de jugadores deudores más críticos (ordenados por meses adeudados).
- Próximos cumpleaños (dentro de los 30 días siguientes).
- Últimos 8 pagos registrados con acceso directo al comprobante.
- **Actualización automática** de stats cada 60 segundos vía AJAX polling sin recargar la página.

---

### ⚽ Jugadores (`/jugadores`)
| Archivo | Función |
|---|---|
| `index.php` | Listado con tabla en desktop / tarjetas en mobile. Filtros por categoría y búsqueda. |
| `agregar.php` | Alta de jugador: nombre, DNI, fecha de nacimiento, categoría, tutor, foto de perfil. |
| `editar.php` | Edición completa del jugador incluyendo reemplazo de foto. |
| `eliminar.php` | Baja lógica (cambia estado a Inactivo) con validación CSRF. |
| `ver.php` | Perfil detallado del jugador: datos personales, estado de cuotas por mes/año, foto y tutor. |

---

### 👥 Tutores (`/tutores`)
| Archivo | Función |
|---|---|
| `index.php` | Lista de tutores con tabla en desktop / tarjetas en mobile. Muestra nombre, DNI, teléfono y jugadores asociados. |
| `agregar.php` | Alta de tutor: nombre, apellido, DNI, teléfono, email. |
| `editar.php` | Edición de datos del tutor. |
| `eliminar.php` | Eliminación con protección CSRF. |

---

### 🏷️ Categorías (`/categorias`)
| Archivo | Función |
|---|---|
| `index.php` | Listado de categorías activas/inactivas con tabla en desktop y tarjetas en mobile. |
| `agregar.php` | Alta de categoría: nombre y estado. |
| `editar.php` | Edición de nombre y estado. |
| `eliminar.php` | Eliminación con validación CSRF. |

---

### 💰 Control de Pagos (`/pagos/index.php`)
- Filtro por **mes, año y categoría** con búsqueda por nombre/apellido/DNI.
- Vista de todos los jugadores activos con su estado de pago del período seleccionado.
- **Modal de registro de pago** por jugador: monto, medio de pago (Efectivo/Transferencia/Tarjeta/Mercado Pago/Otro), fecha, observaciones y estado (Pagado/Debe).
- Protección contra cobros duplicados: alerta si el período ya fue abonado.
- Auto-completado del monto con el valor de cuota configurado al marcar "Pagado".
- Botones de **WhatsApp**: envía comprobante PDF al tutor o recordatorio de pago pendiente.
- Tarjetas de resumen con totales: jugadores activos, pagaron, deben, monto recaudado.
- **Barra de progreso** de cobro del mes.
- Botón para **reiniciar comprobantes** (borra historial de numeración, útil al inicio de año).
- Diseño dual: tabla en desktop, tarjetas en mobile.
- **Actualización automática** de las tarjetas de resumen cada 60 s (AJAX polling).

---

### 📄 Comprobantes (`/pagos`)
| Archivo | Función |
|---|---|
| `comprobante.php` | Vista web del comprobante. Acceso por ID (interno) o código público (compartible sin login). |
| `comprobante_pdf.php` | Genera y descarga el comprobante en PDF usando Dompdf, con el mismo diseño que la vista web. |
| `exportar_comprobantes_zip.php` | Genera un ZIP con todos los comprobantes PDF de un año o mes específico. |
| `registrar.php` | Procesa el formulario de pago (POST), genera el comprobante automáticamente. |
| `reset_comprobantes.php` | Reinicia la numeración correlativa de comprobantes. |

**Funciones de la vista web del comprobante:**
- **Toolbar de acciones** tipo Mercado Pago con 5 botones verticales: PDF, Imprimir, Imagen, Tutor (WhatsApp), Compartir.
- **Exportar como imagen (PNG):** usa `html2canvas` para capturar el comprobante visualmente y descargarlo o compartirlo por la API nativa del celular.
- **Compartir:** Web Share API en móviles; modal con opciones (WhatsApp, copiar enlace, PDF) en desktop.
- Numeración correlativa anual automática (ej: `0001/2026`).
- Código público único para compartir el comprobante sin exponer IDs internos.

---

### 📊 Historial de Pagos (`/pagos/historial.php`)
- Historial completo de pagos y comprobantes del año, filtrable por mes, estado, categoría y nombre.
- Totales de registros pagados, pendientes y monto recaudado.
- Tabla de comprobantes emitidos con acceso rápido a cada comprobante y PDF.
- **Modal de descarga ZIP:** selector de período (año completo o mes específico) con preview dinámico de la selección antes de descargar.
- Botón de recordatorio por WhatsApp para pagos pendientes.
- Diseño dual: tabla en desktop, tarjetas en mobile.

---

### 📈 Reportes (`/reportes`)
| Archivo | Función |
|---|---|
| `pdf.php` | Reporte completo en PDF: jugadores activos, deudores del año, recaudación por mes. Compatible con Dompdf. |
| `excel.php` | Exporta los datos a formato Excel (.xlsx o CSV). |

---

### 👤 Usuarios (`/usuarios`)
| Archivo | Función |
|---|---|
| `index.php` | Listado de usuarios del sistema. Tabla en desktop, tarjetas en mobile con avatar autogenerado. |
| `agregar.php` | Alta de usuario con rol (Administrador, etc.) y contraseña hasheada. |
| `editar.php` | Edición de nombre, usuario, rol y estado activo/inactivo. |
| `eliminar.php` | Baja de usuario con validación CSRF. |

---

### ⚙️ Configuración (`/configuracion/index.php`)
- Nombre de la institución, dirección, teléfono, email.
- Logo del club (subida de imagen, usada en comprobantes PDF y encabezados).
- **Valor de cuota mensual** (usado como monto por defecto en el modal de pagos).

---

### 🔒 Backup (`/backup`)
- Generación de respaldo completo de la base de datos MySQL en formato `.sql` con un clic.

---

### 🔄 Actualización en tiempo real (`/includes/stats_json.php`)
- Endpoint JSON liviano que responde con estadísticas actualizadas y cierra la conexión.
- Usado por `dashboard.php` y `pagos/index.php` con `setInterval` + `fetch()` cada 60 segundos.
- **No usa WebSockets ni SSE** (incompatibles con hosting compartido por el límite de queries/hora). El polling cada 60 s es suficiente para este caso de uso y es totalmente compatible con cualquier hosting.

---

## 🛠️ Tecnologías utilizadas

### Backend

| Tecnología | Por qué se usa |
|---|---|
| **PHP 8+ nativo** | Sin overhead de frameworks. Máxima compatibilidad con hosting compartido. Código simple, directo y fácil de mantener. |
| **MySQL / MariaDB** | Base de datos relacional robusta, ampliamente soportada en todo tipo de hosting. |
| **PDO (PHP Data Objects)** | Capa de abstracción de base de datos con soporte para sentencias preparadas, previniendo SQL Injection sin importar el motor de BD. |
| **Dompdf** | Librería PHP pura que convierte HTML+CSS a PDF. Permite usar la misma plantilla HTML tanto para la vista web como para el PDF generado, garantizando fidelidad visual. |
| **`password_hash` / `password_verify`** | Funciones nativas de PHP para hasheo seguro de contraseñas con bcrypt. |

### Frontend

| Tecnología | Por qué se usa |
|---|---|
| **Bootstrap 5.3** | Sistema de grillas, componentes responsive (modales, badges, alerts) y utilidades CSS que aceleran el desarrollo sin comprometer la personalización. |
| **CSS3 personalizado** | Variables CSS propias para el sistema de colores, tarjetas (`card-modern`, `stat-card`, `mob-list-card`), animaciones y diseño premium sobre Bootstrap. |
| **JavaScript (Vanilla ES6)** | Sin dependencias innecesarias (jQuery, etc.). Lógica de modales de pago, validaciones, sharing API, fetch polling y html2canvas. |
| **Chart.js** | Gráficos interactivos y animados (barras y torta) para visualizar métricas financieras en el dashboard. CDN, sin instalación. |
| **html2canvas** | Captura el DOM del comprobante como imagen PNG de alta resolución. Permite "compartir como imagen" igual que Mercado Pago. |
| **Font Awesome 6** | Iconografía consistente en toda la interfaz. CDN. |
| **Google Fonts (Inter)** | Tipografía moderna y legible que eleva la percepción visual del producto. |

### Diseño / UX

| Patrón | Descripción |
|---|---|
| **Mobile-First** | Todos los módulos tienen vista de tabla en desktop (≥768px) y vista de tarjetas en mobile (<768px) usando las clases `d-none d-md-block` / `d-md-none` de Bootstrap. |
| **Modo oscuro / claro** | Soporte via `data-bs-theme` de Bootstrap 5. |
| **Glassmorphism + gradientes** | Tarjetas con `backdrop-filter`, gradientes en íconos y cabeceras para un look premium. |
| **Micro-animaciones** | Hover effects, transiciones de opacidad en actualizaciones de valores, spinners en generación de imagen. |

---

## 🗃️ Estructura del proyecto

```
ultima/
├── assets/
│   ├── css/
│   │   ├── style.css              # Estilos globales del sistema de administración
│   │   └── comprobante.css        # Estilos específicos del comprobante (web y PDF)
│   └── js/                        # Scripts adicionales (si aplica)
│
├── backup/                        # Módulo de respaldo de BD
├── categorias/                    # CRUD de categorías
├── config/
│   ├── config.php                 # Configuración global, funciones de ayuda, BASE_URL dinámica
│   ├── conexion.php               # Conexión PDO a MySQL
│   └── comprobantes.php           # Lógica de generación, numeración y consulta de comprobantes
│
├── configuracion/                 # Panel de configuración del club
├── includes/
│   ├── header.php                 # Head HTML, CSS, sesión, navbar
│   ├── footer.php                 # Scripts JS, cierre de body
│   ├── sidebar.php                # Menú lateral de navegación
│   ├── navbar.php                 # Barra superior
│   ├── comprobante_template.php   # Plantilla HTML del comprobante (usada en web y PDF)
│   └── stats_json.php             # Endpoint JSON para polling AJAX de estadísticas
│
├── jugadores/                     # CRUD + perfil de jugadores
├── libs/
│   └── dompdf/                    # Librería Dompdf para generación de PDF
│
├── pagos/
│   ├── index.php                  # Control de cuotas mensuales
│   ├── historial.php              # Historial de pagos y comprobantes
│   ├── registrar.php              # Procesamiento POST del formulario de pago
│   ├── comprobante.php            # Vista web del comprobante
│   ├── comprobante_pdf.php        # Generador de PDF con Dompdf
│   ├── exportar_comprobantes_zip.php # Exportación masiva en ZIP
│   └── reset_comprobantes.php     # Reinicio de numeración de comprobantes
│
├── reportes/
│   ├── pdf.php                    # Reporte general en PDF
│   └── excel.php                  # Exportación a Excel/CSV
│
├── tutores/                       # CRUD de tutores
├── uploads/
│   ├── jugadores/                 # Fotos de perfil de jugadores
│   ├── tutores/                   # Fotos de tutores
│   ├── logo/                      # Logo del club
│   └── zip_export/                # ZIPs temporales (se eliminan tras la descarga)
│
├── usuarios/                      # CRUD de usuarios del sistema
├── dashboard.php                  # Panel principal
├── login.php                      # Autenticación
├── logout.php                     # Cierre de sesión
├── index.php                      # Redirección al dashboard
├── install.php                    # Instalador inicial
└── database.sql                   # Estructura e datos iniciales de la BD
```

---

## 🎨 Patrones de diseño

### 1. Módulo independiente por entidad (MVC simplificado)
Cada entidad (jugadores, pagos, tutores, etc.) tiene su propio directorio con archivos separados para listar (`index`), crear (`agregar`), editar (`editar`) y eliminar (`eliminar`). La lógica de negocio se maneja en el mismo archivo PHP antes de renderizar el HTML (patrón Page Controller).

### 2. Template de comprobante reutilizable
El archivo `includes/comprobante_template.php` es incluido tanto por `comprobante.php` (vista web) como por `comprobante_pdf.php` (Dompdf) con la misma variable `$datos`. Esto garantiza que el PDF sea visualmente idéntico a la vista en pantalla — un solo source of truth para el diseño del recibo.

### 3. Diseño dual Desktop / Mobile
Todos los módulos de listado implementan el patrón de **vista doble**:
- `<div class="table-responsive d-none d-md-block">` — tabla completa en desktop.
- `<div class="d-md-none">` — tarjetas compactas en mobile usando las clases `mob-list-card`, `mob-list-header`, `mob-list-actions`, etc.

### 4. Código público para comprobantes compartibles
Los comprobantes no se comparten por ID interno sino por un `codigo_publico` generado con `bin2hex(random_bytes(16))`. Esto permite enviar el enlace al tutor sin exponer la estructura interna de la BD ni requerir autenticación del receptor.

### 5. Token CSRF en todos los formularios destructivos
Todos los formularios de creación, edición y eliminación incluyen un token CSRF (`generarToken()` / `validarToken()`), protegiendo contra ataques de falsificación de peticiones entre sitios.

### 6. BASE_URL dinámica
`config.php` calcula automáticamente la URL base comparando `DOCUMENT_ROOT` con la ruta física del proyecto. Esto permite desplegar el sistema en `/` o en cualquier subcarpeta (como `/ultima/`) sin modificar configuración.

### 7. Polling AJAX para actualizaciones en tiempo real
En lugar de WebSockets (requieren proceso de servidor separado) o SSE (genera conexiones persistentes que agotan el límite de queries en hosting compartido), se usa `fetch()` + `setInterval()` cada 60 segundos. El endpoint `stats_json.php` responde con JSON y cierra la conexión inmediatamente — compatible con cualquier hosting.

---

## 🔐 Seguridad

| Medida | Implementación |
|---|---|
| **SQL Injection** | Todas las queries usan `PDO::prepare()` + `execute()` con parámetros enlazados. |
| **CSRF** | Token dinámico en sesión (`$_SESSION['csrf_token']`) validado en todo formulario POST. |
| **XSS** | Toda salida de datos de usuario pasa por `htmlspecialchars()`. |
| **Contraseñas** | Almacenadas con `password_hash()` (bcrypt). Verificadas con `password_verify()`. |
| **Control de acceso** | `requiereLogin()` y `requiereRol(['Administrador'])` en cada página protegida. |
| **Headers HTTP** | `X-Frame-Options`, `X-Content-Type-Options`, `X-XSS-Protection`, `Referrer-Policy` en cada respuesta. |
| **Acceso a uploads** | Los directorios de subida están fuera de acceso directo o protegidos. |

---

## 🚀 Instalación

### Requisitos
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Extensiones PHP: `pdo_mysql`, `zip`, `gd` o `imagick` (para Dompdf)
- Servidor web: Apache, Nginx, XAMPP, LAMPP, cPanel

### Pasos

1. **Clonar / subir** los archivos al servidor en el directorio deseado.
2. **Importar** `database.sql` en MySQL para crear las tablas y datos iniciales.
3. **Configurar** las credenciales de BD en `config/conexion.php`:
   ```php
   $host = 'localhost';
   $db   = 'nombre_base_de_datos';
   $user = 'usuario';
   $pass = 'contraseña';
   ```
4. **Acceder** a `install.php` para verificar la instalación (opcional).
5. **Ingresar** con las credenciales iniciales de administrador definidas en `database.sql`.

> **Hosting compartido:** El sistema está optimizado para hosting compartido. El polling AJAX usa mínimas queries (2 por ciclo cada 60 segundos). No requiere soporte de WebSockets, Node.js ni procesos de servidor persistentes.

---

*Desarrollado con foco en rendimiento, seguridad y experiencia móvil premium.*
