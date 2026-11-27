# Sistema web interno para la gestión y control de pedidos y despachos — Loreanne

Proyecto del curso **Gestión de Proyectos** (Ingeniería de Sistemas, UCV).
Aplicación web en **PHP 8 + MySQL/MariaDB (PDO)** que implementa el MVP definido en el informe:
registro de pedidos, gestión de clientes, control de pagos, seguimiento de estados,
gestión de despachos por zona, consulta con filtros y acceso controlado por perfiles.

## Requisitos
- XAMPP (o cualquier servidor con PHP 8.0+ y MySQL/MariaDB). Extensión `pdo_mysql` activa.

## Instalación (XAMPP)
1. Copia la carpeta `loreanne_pedidos` dentro de `C:\xampp\htdocs\`.
2. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
3. Abre phpMyAdmin (`http://localhost/phpmyadmin`) → pestaña **Importar** → selecciona
   `base_de_datos/sistema_loreanne.sql` → **Continuar**. Se crea la base `sistema_loreanne` con datos de ejemplo.
4. Si tu MySQL tiene otra contraseña o puerto, edita `config/PDO_loreanne.php`.
5. Entra a `http://localhost/loreanne_pedidos/`.

## Usuarios de prueba
| Perfil | Usuario | Contraseña |
|---|---|---|
| Administrador | admin | admin123 |
| Atención de pedidos | atencion | atencion123 |
| Logística y despacho | logistica | logistica123 |

## Funcionalidades del MVP
| # | Funcionalidad del informe | Archivo |
|---|---|---|
| 1 | Registro de pedidos | `pedido_nuevo.php` |
| 2 | Gestión de clientes | `clientes.php` |
| 3 | Control de pagos (pendiente, en verificación, confirmado, observado) | `pedido_ver.php` |
| 4 | Seguimiento de pedidos (estados e historial) | `pedido_ver.php` |
| 5 | Gestión de despachos por zona y motorizado | `despachos.php` |
| 6 | Consulta y filtros (código, cliente, fecha, pago, zona, estado) | `pedidos.php` |
| 7 | Acceso controlado por usuario y perfil | `login.php`, `usuarios.php`, `includes/bootstrap.php` |

Panel de resumen: `inicio.php`.

## Reglas de negocio principales
- Un pedido nace en **Pendiente de pago** y solo pasa a **Confirmado** cuando el pago está completo y confirmado.
- Estados: Pendiente de pago → Confirmado → En preparación → En despacho → Entregado (o Cancelado).
- Un pedido pasa a **En despacho** al iniciar la ruta del despacho y a **Entregado** al marcarlo; el despacho se completa cuando todos sus pedidos fueron entregados.
- Los pedidos confirmados se agrupan por zona para asignarlos a un mismo motorizado y reducir el costo de delivery; el sistema muestra el costo por pedido.

## Seguridad
- Contraseñas con `password_hash` (bcrypt). Consultas con sentencias preparadas (PDO).
- Protección CSRF en todos los formularios y escape de salida con `htmlspecialchars`.
- Permisos por perfil verificados en el servidor.

## Estructura
```
loreanne_pedidos/
├─ config/PDO_loreanne.php      Conexión PDO
├─ includes/                    bootstrap.php (sesión, permisos), logica.php (reglas), layout.php (plantilla)
├─ assets/style.css             Estilos
├─ base_de_datos/sistema_loreanne.sql
└─ index.php, login.php, logout.php, inicio.php, pedidos.php, pedido_nuevo.php,
   pedido_ver.php, clientes.php, despachos.php, usuarios.php
```
