<?php

namespace TicketbaiWS\Tests;

use PHPUnit\Framework\TestCase;
use TicketbaiWS\Client;
use TicketbaiWS\Cuenta;
use TicketbaiWS\Resource\Sii;
use TicketbaiWS\Response;
use TicketbaiWS\Webhook;

final class SiiTest extends TestCase
{
    /** @var FakeTransport */
    private $http;

    private function client(): Client
    {
        $this->http = new FakeTransport();
        return new Client('TOKEN', 'B01000012', ['transport' => $this->http]);
    }

    private function cuerpo(): array
    {
        return json_decode($this->http->ultima()['body'], true);
    }

    public function testEnviarRecibidasSincrono(): void
    {
        $c = $this->client();
        $f = ['fecha' => '20/11/2026', 'nif' => 'B01000017', 'num_factura' => '1', 'bases' => [['importe' => 100, 'tipo_iva' => 21]]];
        $c->sii()->enviarRecibidas([5 => $f], true);
        $p = $this->http->ultima();
        $this->assertSame('POST', $p['method']);
        $this->assertSame('https://api-test.ticketbaiws.eus/sii-recibidas/', $p['url']);
        $this->assertSame(['facturas' => [$f], 'sincrono' => true], $this->cuerpo());
    }

    public function testBajaRecibidasEsDeleteSinSincrono(): void
    {
        $c = $this->client();
        $c->sii()->bajaRecibidas([['nif' => 'B01000017', 'num_factura' => '1', 'fecha' => '20/11/2026']]);
        $this->assertSame('DELETE', $this->http->ultima()['method']);
        $this->assertArrayNotHasKey('sincrono', $this->cuerpo());
    }

    public function testEmitidasFiltraPorLibro(): void
    {
        $c = $this->client();
        $c->sii()->emitidas(['estado' => Sii::INCORRECTO, 'libro' => 'recibidas']);
        $p = $this->http->ultima();
        $this->assertSame('GET', $p['method']);
        $this->assertSame('https://api-test.ticketbaiws.eus/sii-envios/', $p['url']);
        $this->assertSame(['estado' => 'INCORRECTO', 'libro' => 'emitidas'], $this->cuerpo());
        $c->sii()->recibidas(['nif_emisor' => 'B01000017']);
        $this->assertSame('https://api-test.ticketbaiws.eus/sii-recibidas/', $this->http->ultima()['url']);
    }

    public function testResultadoParcial(): void
    {
        $c = $this->client();
        $this->http->responder(200, ['result' => 'PARTIAL', 'return' => [['result' => 'OK'], ['result' => 'ERROR']], 'msg' => '1 invoice(s) with errors']);
        $r = $c->sii()->enviarRecibidas([['nif' => 'X'], ['nif' => 'Y']]);
        $this->assertSame(Response::PARTIAL, $r->getResult());
        $this->assertTrue($r->isPartial());
        $this->assertFalse($r->isError());
        $this->assertFalse($r->isSuccess());
        $this->assertCount(2, $r->getData());
    }

    public function testEventoWebhookYActivarSii(): void
    {
        $this->assertContains(Webhook::EVENTO_SII_ENVIO, Webhook::EVENTOS);
        $http = new FakeTransport();
        $cuenta = new Cuenta('DEV', 'B00000000', ['transport' => $http]);
        $cuenta->activarSii('B01000012');
        $this->assertSame('PUT', $http->ultima()['method']);
        $this->assertSame(['sii' => true], json_decode($http->ultima()['body'], true));
    }
}
