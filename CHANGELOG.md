# Changelog

Formato basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/); versionado [SemVer](https://semver.org/lang/es/).

## [1.4.0] - 2026-12-01

Cubre la especificación `openapi.json` 1.0.12.

### Añadido
- SII: `$client->sii()` con `emitidas()`, `recibidas()`, `registros()`, `enviarRecibidas()` y `bajaRecibidas()`, y constantes de estado (`Sii::CORRECTO`, `Sii::INCORRECTO`...).
- `Response::PARTIAL` e `isPartial()`: resultado de los lotes del SII con alguna factura con error.
- Evento de webhook `Webhook::EVENTO_SII_ENVIO` (`sii_envio`), incluido en `Webhook::EVENTOS`.
- `Cuenta::activarSii()`.
- Clase de un solo fichero: `sii_envios_consulta()`, `sii_recibidas_consulta()`, `sii_recibidas_alta()` y `sii_recibidas_baja()`; `get_last_result()` admite `PARTIAL`.

### Cambiado
- `isSuccess()` devuelve `true` solo con `OK` o `PENDING` (antes, cualquier resultado que no fuera `ERROR`; hasta ahora no había otro). `PARTIAL` no cuenta como éxito.

## [1.3.0] - 2026-11-28

Cubre la especificación `openapi.json` 1.0.9.

### Añadido
- `consultarWebhook($codigo)` (GET `/webhooks/{codigo}/`) y `eliminarWebhook($codigo)` (DELETE `/webhooks/{codigo}/`).
- Clase de un solo fichero: `webhook_consulta($codigo)` y `webhooks_baja($codigo)`.

### Cambiado
- Documentado que todos los avisos de webhook llevan en el JSON `codigo_webhook`, `nif` y `evento` (`cambio_estado` lo incluye desde el 28/11/2026). `Webhook::recibir()` ya tomaba el evento de la cabecera `X-TbaiWs-Topic`, así que no cambia nada para quien la use.

## [1.2.0] - 2026-11-22

Cubre la especificación `openapi.json` 1.0.6.

### Añadido
- Clientes y productos de la herramienta de facturación: `$client->clientes()` (`buscar()`, `porNif()`, `obtener()`, `crear()`, `modificar()`) y `$client->productos()` (`buscar()`, `obtener()`), más `Productos::linea()` para convertir un producto en una línea de factura.
- `Response::getCount()`: total de resultados de los listados paginados.
- Clase de un solo fichero: `clientes_consulta()`, `cliente_consulta()`, `cliente_alta()`, `cliente_modificar()`, `productos_consulta()` y `producto_consulta()`.

## [1.1.0] - 2026-11-22

Cubre la especificación `openapi.json` 1.0.5.

### Añadido
- Factura electrónica B2B (Ley Crea y Crece, SPFE de la AEAT): `$client->spfe()` con `pago()`, `rechazo()`, `cobro()`, `impago()`, `comunicarEstado()`, `anularEstado()`, `estados()`, `recibidas()` y `recibidasDesde()`.
- `Cuenta::activarSpfe($nif, $activar = true)` y parámetro `spfe` en `crearEmpresa()` / `editarEmpresa()`.
- Eventos de webhook: `crearWebhook(..., $eventos)` y constantes `Webhook::EVENTO_*` (`cambio_estado`, `spfe_envio`, `spfe_estado`, `spfe_recibida`). `Webhook::recibir()` devuelve también `evento`.
- Clase de un solo fichero: `spfe_estados_alta()`, `spfe_estados_consulta()` y `spfe_recibidas_consulta()`.

### Cambiado
- Documentado que `facturae()` solo existe en producción.

## [1.0.0] - 2026-11-21

Primera versión publicada en Packagist. Cubre la especificación `openapi.json` 1.0.3.

### Añadido
- `TicketbaiWS\Client`: facturas TicketBAI y Verifactu, documento de representación, LROE de Batuz (recibidas, gastos sin factura, criterio de caja), webhooks, validación de NIF.
- `TicketbaiWS\Cuenta`: empresas y licencias con el token de desarrollador.
- `TicketbaiWS\Response` con `isOk()`, `isPending()`, `isError()`, `getData()`, `getMessages()`.
- `TicketbaiWS\Webhook` para verificar la firma HMAC de los avisos.
- Reintentos automáticos ante HTTP 429 (respeta `Retry-After`).
- Transporte HTTP intercambiable (`TransportInterface`).
- `legacy/class_ticketbaiwsclient.php`: la clase de un solo fichero, revisada, para el código existente.
