<?php

namespace App\Mail;

use App\Models\Compra;
use App\Services\FacturaPDFService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PedidoRecibido extends Mailable
{
    public function __construct(public Compra $compra) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Recibimos tu pedido {$this->compra->referencia}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.pedido-recibido');
    }

    public function attachments(): array
    {
        $servicio = app(FacturaPDFService::class);

        return [
            Attachment::fromData(fn () => $servicio->generarFacturaString($this->compra), $servicio->nombre($this->compra))
                ->withMime('application/pdf'),
        ];
    }
}
