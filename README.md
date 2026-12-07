# Café ByteCupp ☕ — Cafetería digital de la comunidad escolar

Sitio web con PHP + MySQL donde la comunidad escolar consulta el menú, pide su café en línea y lo recoge sin hacer fila.

## Funciones
- Menú con búsqueda y filtro por categoría, carrito y pedidos con ticket imprimible.
- Pantalla *“Cargando café… ██████████ 100%. Ahora sí, podemos empezar a crear.”* al pedir.
- Registro e inicio de sesión (contraseñas cifradas con bcrypt, sesiones, roles cliente/admin).
- Programa de puntos y bonos de descuento.
- Formulario de contacto (problemas con pedidos / quejas y sugerencias).
- Panel de administración con CRUD de productos, categorías, usuarios, pedidos y mensajes.

## Requisitos
PHP 7.4 o superior (extensiones mysqli y fileinfo) y MySQL 5.7+ / MariaDB 10.3+.

## Instalación local (XAMPP)
1. Copia esta carpeta en `htdocs/cafe-bytecupp`.
2. En phpMyAdmin importa `database/cafeteria_digital.sql` (crea la base `cafeteria_digital`).
3. Abre <http://localhost/cafe-bytecupp/>.

Cuentas de prueba (cámbialas antes de publicar):

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@bytecupp.mx | Admin#2026 |
| Cliente | cliente@bytecupp.mx | Cliente#2026 |

## Servidor en la nube
Copia `includes/config.local.php.ejemplo` a `includes/config.local.php` y escribe los datos de tu hosting. Guía completa en `docs/GUIA_DESPLIEGUE.md`.

## Logotipo
El logo está en `Imagenes/logo.png`. Para cambiarlo, reemplaza ese archivo (también acepta `.svg`, `.jpg`, `.webp`); no hay que tocar código.

## Cómo ejecutarlo
Guía paso a paso en `docs/COMO_EJECUTAR.md`.

## Documentación
- `docs/COMO_EJECUTAR.md`
- `docs/MANUAL_TECNICO.md`
- `docs/MANUAL_USUARIO.md`
- `docs/GUIA_DESPLIEGUE.md`
- `docs/CHECKLIST_RUBRICA.md`
