<?php

namespace TicketbaiWS\Resource;

use TicketbaiWS\Client;
use TicketbaiWS\Response;

/**
 * SII (Suministro Inmediato de Información).
 *
 * - Libro de facturas emitidas (SII de la AEAT): Ticketbai WS declara solo las
 *   facturas creadas con crearFactura(); con emitidas() consultas su estado.
 *   Es para empresas de territorio común, o del País Vasco con normativa estatal.
 * - Libro de facturas recibidas (SII de la AEAT, de Araba o de Gipuzkoa, según
 *   donde tribute la empresa): las envías con enviarRecibidas(). En Bizkaia se
 *   usa el LROE (lroeRecibidas()).
 *
 * Solo para empresas con el SII activado (Cuenta::activarSii()). Si no lo está,
 * la respuesta es ERROR.
 *
 * enviarRecibidas() y bajaRecibidas() devuelven una fila por factura (result,
 * id, operacion, errores...). El result general es OK, PARTIAL (alguna factura
 * con error: Response::isPartial()) o ERROR. Los registros se envían en unos
 * minutos; con $sincrono = true en la misma llamada (cada fila trae estado y csv).
 *
 *   $r = $tbai->sii()->enviarRecibidas([$factura]);
 *   $tbai->sii()->recibidas(['estado' => Sii::INCORRECTO]);
 */
final class Sii
{
    // Estados de los registros (campo «estado» y filtro «estado» de las consultas)
    const PENDIENTE = 'PENDIENTE';
    const CORRECTO = 'CORRECTO';
    const INCORRECTO = 'INCORRECTO';
    const ERROR_TEMPORAL = 'ERROR_TEMPORAL';
    const BAJA = 'BAJA';
    const ACEPTADO_CON_ERRORES = 'ACEPTADO_CON_ERRORES';
    const ESPERANDO_HACIENDA = 'ESPERANDO_HACIENDA';
    const SUSTITUIDO = 'SUSTITUIDO';
    const DESCARTADO = 'DESCARTADO';

    const LIBRO_EMITIDAS = 'emitidas';
    const LIBRO_RECIBIDAS = 'recibidas';

    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /sii-envios/ — registros de los dos libros, del más nuevo al más antiguo.
     * $filtros: libro (emitidas|recibidas), id, serie, numero, factura, estado
     * (constantes de esta clase), desde, hasta (dd/mm/aaaa), limite (100; máx. 1000), offset.
     *
     * @param array<string,mixed> $filtros
     */
    public function registros(array $filtros = []): Response
    {
        return $this->client->peticion('GET', 'sii-envios', $filtros);
    }

    /**
     * Libro de emitidas: estado de las facturas declaradas al SII de la AEAT.
     *
     * @param array<string,mixed> $filtros los de registros()
     */
    public function emitidas(array $filtros = []): Response
    {
        return $this->registros(array_merge($filtros, ['libro' => self::LIBRO_EMITIDAS]));
    }

    /**
     * GET /sii-recibidas/ — libro de recibidas. Filtros de registros() (sin libro) más nif_emisor.
     *
     * @param array<string,mixed> $filtros
     */
    public function recibidas(array $filtros = []): Response
    {
        return $this->client->peticion('GET', 'sii-recibidas', $filtros);
    }

    /**
     * POST /sii-recibidas/ — de 1 a 1000 facturas. Formato basado en
     * lroe-recibidas: fecha, nombre_social, nif (y pais/tipo_documento si es
     * extranjero), serie, num_factura, importe_total, fecha_registro_contable,
     * bases (1 a 12: base_imponible o importe, tipo_iva, cuota_deducible...).
     * Con rectificativa = true: num_factura_rectificada y fecha_rectificada.
     * Si la factura ya está en el SII se envía como modificación.
     *
     * @param array<int,array<string,mixed>> $facturas
     */
    public function enviarRecibidas(array $facturas, bool $sincrono = false): Response
    {
        return $this->client->peticion('POST', 'sii-recibidas', $this->lote($facturas, $sincrono));
    }

    /**
     * DELETE /sii-recibidas/ — baja. Para identificar cada factura bastan nif
     * (y pais si es extranjero), serie, num_factura y fecha. Cada fila vuelve
     * con operacion «baja» (se envía la baja a Hacienda) o «descartada» (aún no
     * se había enviado: no se envía nada).
     *
     * @param array<int,array<string,mixed>> $facturas
     */
    public function bajaRecibidas(array $facturas, bool $sincrono = false): Response
    {
        return $this->client->peticion('DELETE', 'sii-recibidas', $this->lote($facturas, $sincrono));
    }

    /**
     * @param array<int,array<string,mixed>> $facturas
     * @return array<string,mixed>
     */
    private function lote(array $facturas, bool $sincrono): array
    {
        $datos = ['facturas' => array_values($facturas)];
        if ($sincrono) {
            $datos['sincrono'] = true;
        }
        return $datos;
    }
}
