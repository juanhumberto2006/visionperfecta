# Visión Perfecta

Tienda en línea y control de inventario para una óptica. Laravel 12, Livewire 3, MySQL.

## Usarla en tu PC (Windows)

Necesitas PHP 8.2 o superior, Composer, Node.js 20.19 o superior y MySQL (XAMPP sirve).

1. Enciende MySQL.
2. Ejecuta `instalar.bat`. Crea `.env`, la base de datos, las tablas, el administrador y el catálogo de ejemplo.
3. Guarda la contraseña del administrador que aparece en la ventana.
4. Ejecuta `iniciar.bat` y abre http://localhost:8000. El panel está en `/admin`.

Si tu MySQL tiene contraseña, escríbela en `DB_PASSWORD` dentro de `.env` y vuelve a ejecutar `instalar.bat`. Se puede repetir sin perder datos.

## Datos de la óptica

Están al final de `.env`: nombre, NIT, dirección, teléfono, correo, IVA y cuenta para transferencias.
`precio_venta` se guarda **sin IVA**; la tienda siempre muestra el precio **con IVA**.

## Cómo funciona

- **Stock:** suma de los lotes activos y sin vencer. Solo entra al finalizar una compra a proveedor.
- **Pedido:** al crearse aparta las unidades (primero los lotes que vencen antes) y queda `pendiente`.
- **Estados:** pendiente, enviado, entregado. Si se cancela, las unidades vuelven al inventario.
- **Transferencia:** no se puede marcar como enviado hasta confirmar el pago.
- **Administradores:** `php artisan tienda:admin correo@ejemplo.com` convierte una cuenta existente.

## Correos

Con `MAIL_MAILER=log` no se envía nada. Para enviar, usa `MAIL_MAILER=smtp` y los datos de tu proveedor.

## Pruebas

    php artisan test

## Publicarla en internet

Sirve cualquier servicio que acepte un `Dockerfile` y una base MySQL. Configura estas variables en el servicio:

| Variable | Valor |
| --- | --- |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_KEY` | resultado de `php artisan key:generate --show` |
| `APP_URL` | la dirección pública, con `https://` |
| `APP_LOCALE` | `es` |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | los de tu base |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` si la base exige TLS |
| `TRUSTED_PROXIES` | `*` si el servicio pone HTTPS delante |
| `SESSION_SECURE_COOKIE` | `true` |
| `TIENDA_*`, `MAIL_*`, `ADMIN_*` | tus datos |

El contenedor crea las tablas al arrancar. Después ejecuta una vez `php artisan db:seed --force` para crear el administrador.
Las fotos subidas viven en `storage/app/public`: usa un volumen persistente o se perderán en cada despliegue.

Antes de publicar revisa `composer audit` y `npm audit`.
